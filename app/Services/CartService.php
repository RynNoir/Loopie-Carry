<?php

namespace App\Services;

use App\Enums\ProductType;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Pengelola keranjang belanja di session (tamu) dan sinkronisasi akun pelanggan (F16).
 * Harga, DP, dan stok selalu divalidasi dan dihitung ulang di server.
 */
class CartService
{
    private const SESSION_KEY = 'cart.items';

    private const CHECKOUT_TYPE_KEY = 'cart.checkout_type';

    private const HYDRATED_USER_KEY = 'cart.hydrated_user_id';

    public function __construct(
        private readonly PricingService $pricing,
    ) {}

    /**
     * Buat kunci unik item berdasarkan product_id dan kombinasi opsi terpilih.
     *
     * @param  array<int|string, int|string>  $selectedOptions
     */
    public function makeKey(int $productId, array $selectedOptions = []): string
    {
        $normalized = $this->normalizeOptions($selectedOptions);

        return $productId.':'.sha1((string) json_encode($normalized));
    }

    /**
     * Tambah produk ke keranjang dengan validasi tipe, opsi lengkap, dan stok ready stock.
     *
     * @param  array<int|string, int|string>  $selectedOptions
     */
    public function add(Product $product, array $selectedOptions = [], int $qty = 1): void
    {
        $freshProduct = Product::active()->with('options.values')->find($product->id);
        if (! $freshProduct) {
            throw new InvalidArgumentException('Produk tidak tersedia.');
        }

        if ($freshProduct->type === ProductType::Custom) {
            throw new InvalidArgumentException('Produk custom dipesan lewat form Request Custom.');
        }

        $normalizedOptions = $this->normalizeOptions($selectedOptions);

        if (! $this->pricing->isComplete($freshProduct, $normalizedOptions)) {
            throw new InvalidArgumentException('Pilih semua opsi produk terlebih dahulu.');
        }

        // Memastikan seluruh opsi & nilai benar-benar milik produk ini.
        $this->pricing->price($freshProduct, $normalizedOptions);

        $qty = max(1, $qty);
        $items = $this->rawItems();
        $key = $this->makeKey($freshProduct->id, $normalizedOptions);
        $newItemQty = ($items[$key]['qty'] ?? 0) + $qty;

        $this->guardStock($freshProduct, $items, $key, $newItemQty);

        $items[$key] = [
            'product_id' => $freshProduct->id,
            'selected_options' => $normalizedOptions,
            'qty' => $newItemQty,
        ];

        $this->saveItems($items);
    }

    /**
     * Ubah jumlah item di keranjang; jika <= 0, item dihapus.
     */
    public function updateQty(string $key, int $qty): void
    {
        $items = $this->rawItems();
        if (! isset($items[$key])) {
            return;
        }

        if ($qty <= 0) {
            $this->remove($key);

            return;
        }

        $product = Product::active()->find($items[$key]['product_id']);
        if (! $product || $product->type === ProductType::Custom) {
            $this->remove($key);

            throw new InvalidArgumentException('Produk tidak lagi tersedia dan telah dihapus dari keranjang.');
        }

        $this->guardStock($product, $items, $key, $qty);

        $items[$key]['qty'] = $qty;
        $this->saveItems($items);
    }

    public function remove(string $key): void
    {
        $items = $this->rawItems();
        if (! isset($items[$key])) {
            return;
        }

        unset($items[$key]);
        $this->saveItems($items);
    }

    /**
     * Kosongkan seluruh keranjang atau hanya tipe produk tertentu (mis. setelah checkout F09).
     */
    public function clear(?ProductType $onlyType = null): void
    {
        if ($onlyType === null) {
            session()->forget([self::SESSION_KEY, self::CHECKOUT_TYPE_KEY]);

            return;
        }

        $items = $this->rawItems();
        $productIds = array_unique(array_column($items, 'product_id'));
        $products = Product::query()->whereIn('id', $productIds)->pluck('type', 'id');

        $remaining = array_filter(
            $items,
            fn (array $item) => ($products[$item['product_id']] ?? null) !== $onlyType
        );

        $this->saveItems($remaining);
    }

    /**
     * Simpan tipe produk yang dipilih untuk "Checkout yang ini dulu" (Ready atau Pre-order).
     */
    public function selectCheckoutType(ProductType $type): void
    {
        if (! in_array($type, [ProductType::Ready, ProductType::Preorder], true)) {
            throw new InvalidArgumentException('Tipe checkout tidak valid.');
        }

        session()->put(self::CHECKOUT_TYPE_KEY, $type->value);
    }

    public function selectedCheckoutType(): ?ProductType
    {
        $value = session(self::CHECKOUT_TYPE_KEY);
        if (! is_string($value)) {
            return null;
        }

        $type = ProductType::tryFrom($value);

        return in_array($type, [ProductType::Ready, ProductType::Preorder], true) ? $type : null;
    }

    /**
     * Total jumlah unit barang di keranjang (dipakai badge header).
     */
    public function totalQty(): int
    {
        return array_sum(array_map(
            fn (array $item) => max(0, (int) ($item['qty'] ?? 0)),
            $this->rawItems()
        ));
    }

    /**
     * Ambil seluruh item keranjang dengan harga & opsi yang selalu dihitung ulang di server.
     *
     * @return array{
     *     items: Collection<int, array<string, mixed>>,
     *     ready_items: Collection<int, array<string, mixed>>,
     *     preorder_items: Collection<int, array<string, mixed>>,
     *     has_ready: bool,
     *     has_preorder: bool,
     *     is_mixed: bool,
     *     total_qty: int,
     *     unique_count: int,
     *     subtotal: int,
     *     ready_subtotal: int,
     *     preorder_subtotal: int,
     *     dp_percent: int,
     *     dp_amount: int,
     *     remaining_product_amount: int,
     *     checkout_type: ?ProductType
     * }
     */
    public function summary(): array
    {
        $rawItems = $this->rawItems();
        if ($rawItems === []) {
            return $this->emptySummary();
        }

        $products = Product::active()
            ->with(['images', 'category', 'options.values'])
            ->whereIn('id', array_unique(array_column($rawItems, 'product_id')))
            ->get()
            ->keyBy('id');

        $validRaw = [];
        $hydrated = [];
        $sessionDirty = false;

        foreach ($rawItems as $key => $rawItem) {
            $product = $products->get((int) ($rawItem['product_id'] ?? 0));
            if (! $product || $product->type === ProductType::Custom) {
                $sessionDirty = true;

                continue;
            }

            $selectedOptions = $this->normalizeOptions($rawItem['selected_options'] ?? []);
            $qty = max(1, (int) ($rawItem['qty'] ?? 1));

            try {
                if (! $this->pricing->isComplete($product, $selectedOptions)) {
                    $sessionDirty = true;

                    continue;
                }

                $unitPrice = $this->pricing->price($product, $selectedOptions);
                $snapshot = $this->pricing->snapshot($product, $selectedOptions);
            } catch (InvalidArgumentException) {
                $sessionDirty = true;

                continue;
            }

            $canonicalKey = $this->makeKey($product->id, $selectedOptions);
            if ($canonicalKey !== $key) {
                $sessionDirty = true;
            }

            $validRaw[$canonicalKey] = [
                'product_id' => $product->id,
                'selected_options' => $selectedOptions,
                'qty' => $qty,
            ];

            $optionLabels = array_map(fn (array $entry) => $entry['value'], $snapshot);

            $hydrated[] = [
                'key' => $canonicalKey,
                'product' => $product,
                'selected_options' => $selectedOptions,
                'snapshot' => $snapshot,
                'option_labels' => $optionLabels,
                'option_summary' => implode(' · ', $optionLabels),
                'unit_price' => $unitPrice,
                'qty' => $qty,
                'line_total' => $unitPrice * $qty,
                'type' => $product->type,
                'stock_exceeded' => $product->type === ProductType::Ready && $qty > $product->stock,
            ];
        }

        if ($sessionDirty) {
            $this->saveItems($validRaw);
        }

        $collection = collect($hydrated);
        $readyItems = $collection->where('type', ProductType::Ready)->values();
        $preorderItems = $collection->where('type', ProductType::Preorder)->values();

        $hasReady = $readyItems->isNotEmpty();
        $hasPreorder = $preorderItems->isNotEmpty();
        $isMixed = $hasReady && $hasPreorder;

        $readySubtotal = (int) $readyItems->sum('line_total');
        $preorderSubtotal = (int) $preorderItems->sum('line_total');
        $subtotal = $readySubtotal + $preorderSubtotal;

        $dpPercent = (int) setting('dp_percent', 50);
        $dpAmount = $hasPreorder ? $this->pricing->downPayment($preorderSubtotal) : 0;
        $remainingProductAmount = $hasPreorder ? max(0, $preorderSubtotal - $dpAmount) : 0;

        $checkoutType = match (true) {
            $isMixed => $this->selectedCheckoutType(),
            $hasReady => ProductType::Ready,
            $hasPreorder => ProductType::Preorder,
            default => null,
        };

        return [
            'items' => $collection,
            'ready_items' => $readyItems,
            'preorder_items' => $preorderItems,
            'has_ready' => $hasReady,
            'has_preorder' => $hasPreorder,
            'is_mixed' => $isMixed,
            'total_qty' => (int) $collection->sum('qty'),
            'unique_count' => $collection->count(),
            'subtotal' => $subtotal,
            'ready_subtotal' => $readySubtotal,
            'preorder_subtotal' => $preorderSubtotal,
            'dp_percent' => $dpPercent,
            'dp_amount' => $dpAmount,
            'remaining_product_amount' => $remainingProductAmount,
            'checkout_type' => $checkoutType,
        ];
    }

    /**
     * Ambil item siap checkout berdasarkan tipe aktif (untuk F09 Checkout).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function itemsForCheckout(?ProductType $type = null): Collection
    {
        $summary = $this->summary();
        $targetType = $type ?? $summary['checkout_type'];

        if ($targetType === null) {
            return collect();
        }

        return $summary['items']->where('type', $targetType)->values();
    }

    /**
     * Gabungkan keranjang session tamu ke keranjang tersimpan milik akun saat login (F16).
     */
    public function mergeGuestCartIntoUser(User $user): void
    {
        $guestItems = session(self::SESSION_KEY, []);
        $guestItems = is_array($guestItems) ? $guestItems : [];

        $accountItems = $this->loadAccountItems($user->id);

        if ($guestItems === [] && $accountItems === []) {
            session()->put(self::HYDRATED_USER_KEY, $user->id);

            return;
        }

        $merged = $accountItems;
        $combinedProductIds = array_unique(array_merge(
            array_column($accountItems, 'product_id'),
            array_column($guestItems, 'product_id')
        ));

        $products = Product::active()
            ->with('options.values')
            ->whereIn('id', $combinedProductIds)
            ->get()
            ->keyBy('id');

        foreach ($guestItems as $rawItem) {
            $productId = (int) ($rawItem['product_id'] ?? 0);
            $product = $products->get($productId);

            if (! $product || $product->type === ProductType::Custom) {
                continue;
            }

            $selectedOptions = $this->normalizeOptions($rawItem['selected_options'] ?? []);
            if (! $this->pricing->isComplete($product, $selectedOptions)) {
                continue;
            }

            $key = $this->makeKey($product->id, $selectedOptions);
            $qtyToAdd = max(1, (int) ($rawItem['qty'] ?? 1));
            $currentQty = (int) ($merged[$key]['qty'] ?? 0);
            $targetQty = $currentQty + $qtyToAdd;

            if ($product->type === ProductType::Ready) {
                $otherQty = 0;
                foreach ($merged as $existingKey => $existing) {
                    if ($existingKey !== $key && (int) $existing['product_id'] === $product->id) {
                        $otherQty += max(0, (int) $existing['qty']);
                    }
                }

                $maxForKey = max(0, $product->stock - $otherQty);
                $targetQty = min($targetQty, $maxForKey);

                if ($targetQty < 1) {
                    continue;
                }
            }

            $merged[$key] = [
                'product_id' => $product->id,
                'selected_options' => $selectedOptions,
                'qty' => $targetQty,
            ];
        }

        $this->persistAccountItems($user->id, $merged);
        session()->put(self::HYDRATED_USER_KEY, $user->id);

        if ($merged === []) {
            session()->forget([self::SESSION_KEY, self::CHECKOUT_TYPE_KEY]);
        } else {
            session()->put(self::SESSION_KEY, $merged);
        }
    }

    /**
     * @return array<string, array{product_id: int, selected_options: array<int, int>, qty: int}>
     */
    private function rawItems(): array
    {
        $userId = auth()->id();

        if ($userId !== null && session(self::HYDRATED_USER_KEY) !== $userId) {
            $sessionRaw = session(self::SESSION_KEY, []);
            if (! is_array($sessionRaw) || $sessionRaw === []) {
                $accountItems = $this->loadAccountItems((int) $userId);
                if ($accountItems !== []) {
                    session()->put(self::SESSION_KEY, $accountItems);
                }
            }
            session()->put(self::HYDRATED_USER_KEY, $userId);
        }

        $raw = session(self::SESSION_KEY, []);

        return is_array($raw) ? $raw : [];
    }

    /**
     * @param  array<string, array{product_id: int, selected_options: array<int, int>, qty: int}>  $items
     */
    private function saveItems(array $items): void
    {
        if ($items === []) {
            session()->forget([self::SESSION_KEY, self::CHECKOUT_TYPE_KEY]);
        } else {
            session()->put(self::SESSION_KEY, $items);
        }

        if ($userId = auth()->id()) {
            session()->put(self::HYDRATED_USER_KEY, $userId);
            $this->persistAccountItems((int) $userId, $items);
        }
    }

    /**
     * @return array<string, array{product_id: int, selected_options: array<int, int>, qty: int}>
     */
    private function loadAccountItems(int $userId): array
    {
        $encoded = DB::table('user_carts')->where('user_id', $userId)->value('items');
        if (! is_string($encoded) || $encoded === '') {
            return [];
        }

        $decoded = json_decode($encoded, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param  array<string, array{product_id: int, selected_options: array<int, int>, qty: int}>  $items
     */
    private function persistAccountItems(int $userId, array $items): void
    {
        if ($items === []) {
            DB::table('user_carts')->where('user_id', $userId)->delete();

            return;
        }

        $now = now();
        $exists = DB::table('user_carts')->where('user_id', $userId)->exists();

        if ($exists) {
            DB::table('user_carts')
                ->where('user_id', $userId)
                ->update([
                    'items' => json_encode($items),
                    'updated_at' => $now,
                ]);

            return;
        }

        DB::table('user_carts')->insert([
            'user_id' => $userId,
            'items' => json_encode($items),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * @param  array<int|string, int|string>  $selectedOptions
     * @return array<int, int>
     */
    private function normalizeOptions(array $selectedOptions): array
    {
        $normalized = [];
        foreach ($selectedOptions as $optionId => $valueId) {
            if ($valueId === null || $valueId === '') {
                continue;
            }
            $normalized[(int) $optionId] = (int) $valueId;
        }

        ksort($normalized);

        return $normalized;
    }

    /**
     * @param  array<string, array{product_id: int, selected_options: array<int, int>, qty: int}>  $items
     */
    private function guardStock(Product $product, array $items, string $currentKey, int $newItemQty): void
    {
        if ($product->type !== ProductType::Ready) {
            return;
        }

        if ($product->stock < 1) {
            throw new InvalidArgumentException("Stok {$product->name} sedang habis.");
        }

        $otherQty = 0;
        foreach ($items as $key => $item) {
            if ($key !== $currentKey && (int) $item['product_id'] === $product->id) {
                $otherQty += max(0, (int) $item['qty']);
            }
        }

        if (($otherQty + $newItemQty) > $product->stock) {
            throw new InvalidArgumentException("Stok {$product->name} hanya tersedia {$product->stock} pcs.");
        }
    }

    /**
     * @return array{
     *     items: Collection<int, array<string, mixed>>,
     *     ready_items: Collection<int, array<string, mixed>>,
     *     preorder_items: Collection<int, array<string, mixed>>,
     *     has_ready: bool,
     *     has_preorder: bool,
     *     is_mixed: bool,
     *     total_qty: int,
     *     unique_count: int,
     *     subtotal: int,
     *     ready_subtotal: int,
     *     preorder_subtotal: int,
     *     dp_percent: int,
     *     dp_amount: int,
     *     remaining_product_amount: int,
     *     checkout_type: ?ProductType
     * }
     */
    private function emptySummary(): array
    {
        return [
            'items' => collect(),
            'ready_items' => collect(),
            'preorder_items' => collect(),
            'has_ready' => false,
            'has_preorder' => false,
            'is_mixed' => false,
            'total_qty' => 0,
            'unique_count' => 0,
            'subtotal' => 0,
            'ready_subtotal' => 0,
            'preorder_subtotal' => 0,
            'dp_percent' => (int) setting('dp_percent', 50),
            'dp_amount' => 0,
            'remaining_product_amount' => 0,
            'checkout_type' => null,
        ];
    }
}
