<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentKind;
use App\Enums\PaymentStatus;
use App\Enums\ProductType;
use App\Exceptions\InvalidStatusTransition;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;
use Throwable;

/**
 * Pengelola transisi status pesanan dan pengiriman dari panel admin (F11).
 */
class AdminOrderService
{
    public function __construct(
        private readonly ImageUploader $uploader,
        private readonly ShippingService $shipping,
    ) {}

    /**
     * Sementara untuk F11 sebelum F10 (verifikasi pembayaran manual) selesai; diganti di F10.
     * Memungkinkan admin membawa pesanan dari menunggu_dp/menunggu_pembayaran/menunggu_pelunasan sampai lunas.
     */
    public function confirmManualPayment(int $orderId): Order
    {
        return DB::transaction(function () use ($orderId): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);

            [$targetStatus, $kind, $paidColumn] = match ($order->status) {
                OrderStatus::MenungguDp => [OrderStatus::DpDibayar, PaymentKind::Dp, 'paid_dp_at'],
                OrderStatus::MenungguPelunasan => [OrderStatus::Lunas, PaymentKind::Remaining, 'paid_full_at'],
                OrderStatus::MenungguPembayaran => [OrderStatus::Lunas, PaymentKind::Full, 'paid_full_at'],
                default => throw InvalidStatusTransition::between($order->status->label(), 'Konfirmasi Pembayaran'),
            };

            $order->transitionTo($targetStatus);

            $now = now();
            $order->update([$paidColumn => $now]);

            $payment = $order->payments()
                ->where('kind', $kind)
                ->whereIn('status', [PaymentStatus::Pending, PaymentStatus::MenungguVerifikasi])
                ->latest('id')
                ->first();

            if ($payment) {
                $payment->update([
                    'status' => PaymentStatus::Paid,
                    'paid_at' => $now,
                ]);
            } else {
                $amount = match ($kind) {
                    PaymentKind::Dp => $order->dp_amount,
                    PaymentKind::Remaining => $order->remaining_amount,
                    PaymentKind::Full => $order->total,
                };

                $order->payments()->create([
                    'kind' => $kind,
                    'amount' => $amount,
                    'method' => 'manual',
                    'status' => PaymentStatus::Paid,
                    'paid_at' => $now,
                ]);
            }

            return $order->fresh(['items', 'payments']);
        });
    }

    public function startProduction(int $orderId): Order
    {
        return DB::transaction(function () use ($orderId): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $order->transitionTo(OrderStatus::Diproduksi);

            return $order->fresh(['items', 'payments']);
        });
    }

    /**
     * Hitung estimasi ongkir ulang berdasarkan berat aktual produk (gram) untuk pesanan custom.
     *
     * @return array{billable_weight_gram: int, fallback: bool, shipping_cost: ?int, courier: ?string, courier_service: ?string, etd: ?string, services: list<array{courier: string, courier_name: string, service: string, description: string, cost: int, etd: string}>}
     */
    public function quoteShippingForActualWeight(Order $order, int $actualWeightGram): array
    {
        $weightGram = max(1, $actualWeightGram);
        $billableWeight = $this->shipping->calculateWeight([
            ['weight_gram' => $weightGram, 'qty' => 1],
        ]);

        if (! $order->destination_id) {
            return [
                'billable_weight_gram' => $billableWeight,
                'fallback' => true,
                'shipping_cost' => $order->shipping_cost,
                'courier' => $order->courier,
                'courier_service' => $order->courier_service,
                'etd' => $order->etd,
                'services' => [],
            ];
        }

        $quote = $this->shipping->cost(
            $order->destination_id,
            $billableWeight,
            $order->courier ?: null
        );

        if ($quote['fallback'] || $quote['services'] === []) {
            return [
                'billable_weight_gram' => $billableWeight,
                'fallback' => true,
                'shipping_cost' => $order->shipping_cost,
                'courier' => $order->courier,
                'courier_service' => $order->courier_service,
                'etd' => $order->etd,
                'services' => [],
            ];
        }

        $matched = null;
        if ($order->courier && $order->courier_service) {
            $matched = collect($quote['services'])->first(
                fn (array $s) => strtolower($s['courier']) === strtolower((string) $order->courier)
                    && strcasecmp($s['service'], (string) $order->courier_service) === 0
            );
        }

        if (! is_array($matched) && $order->courier) {
            $matched = collect($quote['services'])->first(
                fn (array $s) => strtolower($s['courier']) === strtolower((string) $order->courier)
            );
        }

        $matched ??= $quote['services'][0];

        return [
            'billable_weight_gram' => $billableWeight,
            'fallback' => false,
            'shipping_cost' => (int) $matched['cost'],
            'courier' => $matched['courier'],
            'courier_service' => $matched['service'],
            'etd' => $matched['etd'] !== '' ? $matched['etd'] : $order->etd,
            'services' => $quote['services'],
        ];
    }

    /**
     * Unggah foto hasil rajutan (pre-order/custom), hitung ulang ongkir jika custom/fallback,
     * transisi diproduksi -> foto_hasil_dikirim -> menunggu_pelunasan, dan buat payment remaining.
     */
    public function uploadResultPhoto(
        int $orderId,
        UploadedFile $photo,
        ?int $actualWeightGram = null,
        ?int $shippingCostOverride = null,
    ): Order {
        $newPhotoPath = $this->uploader->store($photo, 'orders/results', 'resultPhoto');
        $oldPhotoPath = null;

        try {
            $updated = DB::transaction(function () use (
                $orderId,
                $newPhotoPath,
                $actualWeightGram,
                $shippingCostOverride,
                &$oldPhotoPath
            ): Order {
                $order = Order::query()->lockForUpdate()->findOrFail($orderId);

                if (! $order->type->usesDownPayment()) {
                    throw InvalidStatusTransition::between($order->status->label(), OrderStatus::FotoHasilDikirim->label());
                }

                if ($order->type === ProductType::Custom && ($actualWeightGram === null || $actualWeightGram < 1)) {
                    throw new InvalidArgumentException('Berat aktual wajib diisi untuk pesanan custom.');
                }

                $order->transitionTo(OrderStatus::FotoHasilDikirim);

                $shippingCost = $order->shipping_cost;
                $courier = $order->courier;
                $courierService = $order->courier_service;
                $etd = $order->etd;
                $savedWeight = $order->actual_weight_gram;

                if ($order->type === ProductType::Custom && $actualWeightGram !== null) {
                    $savedWeight = $actualWeightGram;
                    $quote = $this->quoteShippingForActualWeight($order, $actualWeightGram);

                    if (! $quote['fallback'] && $quote['shipping_cost'] !== null) {
                        $shippingCost = $quote['shipping_cost'];
                        $courier = $quote['courier'];
                        $courierService = $quote['courier_service'];
                        $etd = $quote['etd'];
                    }
                }

                if ($shippingCostOverride !== null) {
                    $shippingCost = max(0, $shippingCostOverride);
                }

                if ($shippingCost === null) {
                    throw new InvalidArgumentException('Ongkos kirim belum tersedia. Isi nominal ongkir terlebih dahulu.');
                }

                $oldPhotoPath = $order->result_photo_path;
                $total = $order->subtotal + $shippingCost;
                $remainingAmount = max(0, $order->subtotal - $order->dp_amount) + $shippingCost;

                $order->update([
                    'result_photo_path' => $newPhotoPath,
                    'actual_weight_gram' => $savedWeight,
                    'courier' => $courier,
                    'courier_service' => $courierService,
                    'etd' => $etd,
                    'shipping_cost' => $shippingCost,
                    'total' => $total,
                    'remaining_amount' => $remainingAmount,
                ]);

                $order->transitionTo(OrderStatus::MenungguPelunasan);
                $this->ensureRemainingPayment($order->fresh(), $remainingAmount);

                return $order->fresh(['items', 'payments']);
            });
        } catch (Throwable $e) {
            $this->uploader->delete($newPhotoPath);
            throw $e;
        }

        if ($oldPhotoPath && $oldPhotoPath !== $newPhotoPath) {
            $this->uploader->delete($oldPhotoPath);
        }

        return $updated;
    }

    /**
     * Untuk pesanan seeder yang sudah berada di status foto_hasil_dikirim agar dapat lanjut ke menunggu_pelunasan.
     */
    public function requestRemainingPayment(int $orderId): Order
    {
        return DB::transaction(function () use ($orderId): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $order->transitionTo(OrderStatus::MenungguPelunasan);

            $remainingAmount = $order->remaining_amount > 0
                ? $order->remaining_amount
                : max(0, $order->subtotal - $order->dp_amount) + ($order->shipping_cost ?? 0);

            $this->ensureRemainingPayment($order, $remainingAmount);

            return $order->fresh(['items', 'payments']);
        });
    }

    public function markPacked(int $orderId): Order
    {
        return DB::transaction(function () use ($orderId): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $order->transitionTo(OrderStatus::Dikemas);

            return $order->fresh(['items', 'payments']);
        });
    }

    public function shipOrder(int $orderId, string $courier, ?string $courierService, string $trackingNumber): Order
    {
        $cleanCourier = strtolower(trim($courier));
        $cleanService = trim((string) $courierService);
        $cleanTracking = trim($trackingNumber);

        if ($cleanCourier === '' || $cleanTracking === '') {
            throw new InvalidArgumentException('Kurir dan nomor resi wajib diisi.');
        }

        return DB::transaction(function () use ($orderId, $cleanCourier, $cleanService, $cleanTracking): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $order->transitionTo(OrderStatus::Dikirim);

            $order->update([
                'courier' => $cleanCourier,
                'courier_service' => $cleanService !== '' ? $cleanService : $order->courier_service,
                'tracking_number' => $cleanTracking,
                'shipped_at' => now(),
            ]);

            return $order->fresh(['items', 'payments']);
        });
    }

    public function markCompleted(int $orderId): Order
    {
        return DB::transaction(function () use ($orderId): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $order->transitionTo(OrderStatus::Selesai);
            $order->update(['completed_at' => now()]);

            return $order->fresh(['items', 'payments']);
        });
    }

    /**
     * Batalkan pesanan yang masih diizinkan, tutup tagihan pending/menunggu verifikasi,
     * kembalikan stok produk ready stock, dan bebaskan slot kuota pre-order/custom mingguan.
     */
    public function cancelOrder(int $orderId, ?string $reason = null): Order
    {
        return DB::transaction(function () use ($orderId, $reason): Order {
            $order = Order::query()->with('items')->lockForUpdate()->findOrFail($orderId);
            $order->transitionTo(OrderStatus::Dibatalkan);

            if ($order->type === ProductType::Ready) {
                foreach ($order->items as $item) {
                    if ($item->product_id) {
                        Product::query()
                            ->whereKey($item->product_id)
                            ->lockForUpdate()
                            ->first()
                            ?->increment('stock', $item->qty);
                    }
                }
            }

            $cleanReason = trim((string) $reason);

            $order->payments()
                ->whereIn('status', [PaymentStatus::Pending, PaymentStatus::MenungguVerifikasi])
                ->update([
                    'status' => PaymentStatus::Rejected,
                    'reject_reason' => $cleanReason !== '' ? $cleanReason : 'Pesanan dibatalkan oleh admin.',
                ]);

            if ($cleanReason !== '') {
                $existingNotes = trim((string) $order->notes);
                $cancelNote = 'Alasan pembatalan: '.$cleanReason;
                $order->update([
                    'notes' => $existingNotes !== '' ? $existingNotes."\n".$cancelNote : $cancelNote,
                ]);
            }

            return $order->fresh(['items', 'payments']);
        });
    }

    public function whatsappUpdateMessage(Order $order): string
    {
        $trackingUrl = Route::has('tracking')
            ? route('tracking', ['kode' => $order->code])
            : url('/lacak?kode='.rawurlencode($order->code));

        $statusDetail = match ($order->status) {
            OrderStatus::DpDibayar => 'Pembayaran DP pesananmu sudah kami terima. Pesanan segera masuk antrean produksi ya.',
            OrderStatus::Diproduksi => 'Pesanan rajutanmu sudah mulai diproduksi.',
            OrderStatus::FotoHasilDikirim, OrderStatus::MenungguPelunasan => 'Pesananmu sudah jadi! Silakan cek foto hasil dan lakukan pelunasan sebesar '.rupiah($order->remaining_amount).' ya.',
            OrderStatus::Lunas => 'Pembayaran pesananmu sudah lunas. Pesanan segera kami kemas.',
            OrderStatus::Dikemas => 'Pesananmu sedang kami kemas dengan aman dan rapi.',
            OrderStatus::Dikirim => 'Pesananmu sudah dikirim via '.strtoupper((string) ($order->courier ?: 'kurir')).($order->tracking_number ? ' dengan nomor resi '.$order->tracking_number : '').'.',
            OrderStatus::Selesai => 'Pesananmu sudah selesai. Terima kasih sudah berbelanja di Loopie Carry!',
            OrderStatus::Dibatalkan => 'Pesananmu berstatus dibatalkan. Hubungi admin bila butuh bantuan lebih lanjut.',
            default => 'Status pesananmu saat ini: '.$order->status->label().'.',
        };

        return "Halo Kak {$order->guest_name}, update pesanan Loopie Carry #{$order->code}:\n{$statusDetail}\n\nCek detail & status pesananmu di sini: {$trackingUrl}";
    }

    public function whatsappUpdateUrl(Order $order): ?string
    {
        $phone = $this->normalizeWhatsapp($order->guest_phone);
        if ($phone === '') {
            return null;
        }

        return 'https://wa.me/'.$phone.'?text='.rawurlencode($this->whatsappUpdateMessage($order));
    }

    private function ensureRemainingPayment(Order $order, int $remainingAmount): void
    {
        $expiryDays = max(1, (int) setting('remaining_expiry_days', 3));

        $existing = $order->payments()
            ->where('kind', PaymentKind::Remaining)
            ->whereIn('status', [PaymentStatus::Pending, PaymentStatus::MenungguVerifikasi, PaymentStatus::Paid])
            ->latest('id')
            ->first();

        if ($existing) {
            if ($existing->status === PaymentStatus::Pending) {
                $existing->update([
                    'amount' => $remainingAmount,
                    'expires_at' => $existing->expires_at ?? now()->addDays($expiryDays),
                ]);
            }

            return;
        }

        $order->payments()->create([
            'kind' => PaymentKind::Remaining,
            'amount' => $remainingAmount,
            'method' => 'manual',
            'status' => PaymentStatus::Pending,
            'expires_at' => now()->addDays($expiryDays),
        ]);
    }

    private function normalizeWhatsapp(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }
}
