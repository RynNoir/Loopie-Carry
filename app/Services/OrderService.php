<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentKind;
use App\Enums\PaymentStatus;
use App\Enums\ProductType;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

/**
 * Pengelola pembuatan pesanan di server dalam transaksi database (F09).
 */
class OrderService
{
    public function __construct(
        private readonly CartService $cart,
        private readonly PricingService $pricing,
        private readonly ShippingService $shipping,
    ) {}

    /**
     * Buat pesanan dari item keranjang berdasarkan tipe checkout terpilih.
     * Keranjang hanya dibersihkan untuk tipe yang di-checkout setelah transaksi sukses commit.
     *
     * @param  array{
     *     guest_name: string,
     *     guest_phone: string,
     *     guest_email?: ?string,
     *     address: string,
     *     destination_id: string,
     *     destination_label: string,
     *     postal_code?: ?string,
     *     courier?: ?string,
     *     courier_service?: ?string,
     *     notes?: ?string,
     *     agreed_policy?: bool,
     *     user_id?: ?int
     * }  $data
     */
    public function createFromCart(array $data, ?ProductType $type = null): Order
    {
        $summary = $this->cart->summary();
        $targetType = $type ?? $summary['checkout_type'];

        if ($summary['total_qty'] === 0 || $targetType === null) {
            throw new InvalidArgumentException('Keranjangmu masih kosong atau tipe pesanan belum dipilih.');
        }

        if (! in_array($targetType, [ProductType::Ready, ProductType::Preorder], true)) {
            throw new InvalidArgumentException('Tipe pesanan checkout tidak valid.');
        }

        if ($targetType->usesDownPayment() && ! ($data['agreed_policy'] ?? false)) {
            throw new InvalidArgumentException('Anda wajib menyetujui Kebijakan Pre-order terlebih dahulu.');
        }

        $checkoutItems = $this->cart->itemsForCheckout($targetType);
        if ($checkoutItems->isEmpty()) {
            throw new InvalidArgumentException('Tidak ada item yang siap untuk di-checkout.');
        }

        $shippingQuote = $this->resolveShippingQuote(
            $checkoutItems,
            (string) $data['destination_id'],
            $data['courier'] ?? null,
            $data['courier_service'] ?? null,
        );

        $order = $this->persistOrderWithRetry(
            $targetType,
            $checkoutItems,
            $data,
            $shippingQuote,
        );

        // Bersihkan hanya item dengan tipe yang baru saja berhasil di-checkout setelah commit.
        $this->cart->clear($targetType);

        return $order;
    }

    /**
     * Hitung ulang berat dan verifikasi pilihan kurir terhadap ShippingService di server.
     *
     * @param  Collection<int, array<string, mixed>>  $items
     * @return array{weight_gram: int, courier: ?string, courier_service: ?string, etd: ?string, shipping_cost: ?int}
     */
    private function resolveShippingQuote(
        Collection $items,
        string $destinationId,
        ?string $courier,
        ?string $courierService,
    ): array {
        $weightGram = $this->shipping->calculateWeight(
            $items->map(fn (array $item) => [
                'product' => $item['product'],
                'qty' => $item['qty'],
            ])->all()
        );

        $quote = $this->shipping->cost($destinationId, $weightGram);

        if ($quote['fallback']) {
            return [
                'weight_gram' => $weightGram,
                'courier' => null,
                'courier_service' => null,
                'etd' => null,
                'shipping_cost' => null,
            ];
        }

        $selectedCourier = strtolower(trim((string) $courier));
        $selectedService = trim((string) $courierService);

        if ($selectedCourier === '' || $selectedService === '') {
            throw new InvalidArgumentException('Pilih kurir pengiriman terlebih dahulu.');
        }

        $matched = collect($quote['services'])->first(
            fn (array $service) => strtolower($service['courier']) === $selectedCourier
                && strcasecmp($service['service'], $selectedService) === 0
        );

        if (! is_array($matched)) {
            throw new InvalidArgumentException('Layanan kurir yang dipilih tidak tersedia. Silakan pilih ulang kurir.');
        }

        return [
            'weight_gram' => $weightGram,
            'courier' => $matched['courier'],
            'courier_service' => $matched['service'],
            'etd' => $matched['etd'] !== '' ? $matched['etd'] : null,
            'shipping_cost' => (int) $matched['cost'],
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $checkoutItems
     * @param  array<string, mixed>  $data
     * @param  array{weight_gram: int, courier: ?string, courier_service: ?string, etd: ?string, shipping_cost: ?int}  $shippingQuote
     */
    private function persistOrderWithRetry(
        ProductType $targetType,
        Collection $checkoutItems,
        array $data,
        array $shippingQuote,
    ): Order {
        $attempts = 0;

        while ($attempts < 3) {
            $attempts++;

            try {
                return DB::transaction(fn () => $this->executeTransaction(
                    $targetType,
                    $checkoutItems,
                    $data,
                    $shippingQuote,
                ));
            } catch (QueryException $e) {
                if ($attempts >= 3 || ! $this->isUniqueCodeViolation($e)) {
                    throw $e;
                }
            }
        }

        throw new RuntimeException('Gagal membuat kode pesanan unik.');
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $checkoutItems
     * @param  array<string, mixed>  $data
     * @param  array{weight_gram: int, courier: ?string, courier_service: ?string, etd: ?string, shipping_cost: ?int}  $shippingQuote
     */
    private function executeTransaction(
        ProductType $targetType,
        Collection $checkoutItems,
        array $data,
        array $shippingQuote,
    ): Order {
        $productIds = $checkoutItems->pluck('product.id')->unique()->sort()->values()->all();

        $lockedProducts = Product::query()
            ->with('options.values')
            ->whereIn('id', $productIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $preparedItems = [];
        $qtyByProduct = [];
        $subtotal = 0;

        foreach ($checkoutItems as $item) {
            $productId = (int) $item['product']->id;
            $product = $lockedProducts->get($productId);

            if (! $product || ! $product->is_active || $product->type !== $targetType) {
                throw new InvalidArgumentException("Produk {$item['product']->name} tidak lagi tersedia.");
            }

            $selectedOptions = $item['selected_options'] ?? [];
            if (! $this->pricing->isComplete($product, $selectedOptions)) {
                throw new InvalidArgumentException("Opsi untuk {$product->name} tidak lagi lengkap.");
            }

            $unitPrice = $this->pricing->price($product, $selectedOptions);
            $snapshot = $this->pricing->snapshot($product, $selectedOptions);
            $qty = max(1, (int) $item['qty']);
            $lineTotal = $unitPrice * $qty;

            $subtotal += $lineTotal;
            $qtyByProduct[$product->id] = ($qtyByProduct[$product->id] ?? 0) + $qty;

            $preparedItems[] = [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'selected_options' => $snapshot,
                'qty' => $qty,
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
            ];
        }

        if ($targetType === ProductType::Ready) {
            foreach ($qtyByProduct as $productId => $totalQty) {
                $product = $lockedProducts->get($productId);
                if (! $product || $product->stock < $totalQty) {
                    $available = $product ? $product->stock : 0;

                    throw new InvalidArgumentException(
                        $available > 0
                            ? "Stok {$product->name} hanya tersisa {$available} pcs."
                            : "Stok {$product->name} sudah habis."
                    );
                }
            }

            foreach ($qtyByProduct as $productId => $totalQty) {
                $lockedProducts->get($productId)->decrement('stock', $totalQty);
            }
        }

        if ($targetType->usesDownPayment()) {
            $this->guardWeeklyPreorderQuota();
        }

        $shippingCost = $shippingQuote['shipping_cost'];
        $total = $subtotal + ($shippingCost ?? 0);
        $dpAmount = $targetType->usesDownPayment() ? $this->pricing->downPayment($subtotal) : 0;
        $remainingAmount = $targetType->usesDownPayment()
            ? max(0, $subtotal - $dpAmount) + ($shippingCost ?? 0)
            : 0;

        $order = Order::create([
            'code' => $this->generateUniqueCode(),
            'user_id' => $data['user_id'] ?? null,
            'guest_name' => trim((string) $data['guest_name']),
            'guest_phone' => trim((string) $data['guest_phone']),
            'guest_email' => isset($data['guest_email']) && trim((string) $data['guest_email']) !== ''
                ? trim((string) $data['guest_email'])
                : null,
            'shipping_address' => [
                'recipient' => trim((string) $data['guest_name']),
                'phone' => trim((string) $data['guest_phone']),
                'address' => trim((string) $data['address']),
                'destination_label' => trim((string) $data['destination_label']),
                'postal_code' => trim((string) ($data['postal_code'] ?? '')),
            ],
            'destination_id' => trim((string) $data['destination_id']),
            'type' => $targetType,
            'courier' => $shippingQuote['courier'],
            'courier_service' => $shippingQuote['courier_service'],
            'etd' => $shippingQuote['etd'],
            'shipping_cost' => $shippingCost,
            'actual_weight_gram' => $shippingQuote['weight_gram'],
            'subtotal' => $subtotal,
            'total' => $total,
            'dp_amount' => $dpAmount,
            'remaining_amount' => $remainingAmount,
            'status' => OrderStatus::initialFor($targetType),
            'notes' => isset($data['notes']) && trim((string) $data['notes']) !== ''
                ? trim((string) $data['notes'])
                : null,
        ]);

        foreach ($preparedItems as $prepared) {
            $order->items()->create($prepared);
        }

        $expiryHours = max(1, (int) setting('dp_expiry_hours', 24));
        $initialPaymentAmount = $targetType->usesDownPayment() ? $dpAmount : $total;

        $order->payments()->create([
            'kind' => $targetType->usesDownPayment() ? PaymentKind::Dp : PaymentKind::Full,
            'amount' => $initialPaymentAmount,
            'method' => 'manual',
            'status' => PaymentStatus::Pending,
            'expires_at' => now()->addHours($expiryHours),
        ]);

        return $order;
    }

    /**
     * Kunci baris pengaturan kuota dan baris order pre-order/custom minggu berjalan dengan lockForUpdate().
     */
    private function guardWeeklyPreorderQuota(): void
    {
        $quotaSetting = Setting::query()
            ->where('key', 'weekly_preorder_quota')
            ->lockForUpdate()
            ->first();

        $quotaLimit = max(1, (int) ($quotaSetting?->value ?? setting('weekly_preorder_quota', 20)));

        $now = Carbon::now('Asia/Jakarta');
        $used = Order::query()
            ->whereIn('type', [ProductType::Preorder, ProductType::Custom])
            ->whereBetween('created_at', [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()])
            ->whereNotIn('status', [OrderStatus::Dibatalkan, OrderStatus::Kedaluwarsa])
            ->lockForUpdate()
            ->count();

        if ($used >= $quotaLimit) {
            throw new InvalidArgumentException('Kuota pre-order minggu ini sudah penuh. Coba lagi minggu depan, ya!');
        }
    }

    private function generateUniqueCode(): string
    {
        $dateSegment = Carbon::now('Asia/Jakarta')->format('ymd');

        for ($attempt = 0; $attempt < 15; $attempt++) {
            $suffix = str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
            $code = "LC-{$dateSegment}-{$suffix}";

            if (! Order::query()->where('code', $code)->exists()) {
                return $code;
            }
        }

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $code = 'LC-'.$dateSegment.'-'.Str::upper(Str::random(4));

            if (! Order::query()->where('code', $code)->exists()) {
                return $code;
            }
        }

        throw new RuntimeException('Tidak dapat menghasilkan kode pesanan unik.');
    }

    private function isUniqueCodeViolation(QueryException $e): bool
    {
        $message = strtolower($e->getMessage());

        return str_contains($message, 'unique')
            || str_contains($message, 'duplicate')
            || (string) $e->getCode() === '23000';
    }
}

