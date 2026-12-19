<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentKind;
use App\Enums\PaymentStatus;
use App\Enums\ProductType;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\Exceptions\ImageException;
use Intervention\Image\ImageManager;
use InvalidArgumentException;
use Throwable;

/**
 * Pengelola pembayaran manual, verifikasi admin, dan kedaluwarsa otomatis (F10).
 */
class PaymentService
{
    private const MAX_PROOF_SIDE = 1600;

    /**
     * Tentukan tagihan aktif yang dapat dibayar atau diverifikasi untuk pesanan ini.
     */
    public function activePaymentFor(Order $order): ?Payment
    {
        $kind = $this->expectedKindFor($order->status);
        if ($kind === null) {
            return null;
        }

        return $order->payments()
            ->where('kind', $kind)
            ->latest('id')
            ->first();
    }

    /**
     * Unggah bukti transfer pembeli ke storage privat (disk local) dan ubah status menjadi menunggu_verifikasi.
     */
    public function uploadProof(int $orderId, UploadedFile $file): Payment
    {
        $newProofPath = $this->storePrivateProof($file);
        $oldProofPath = null;

        try {
            $payment = DB::transaction(function () use ($orderId, $newProofPath, &$oldProofPath): Payment {
                $order = Order::query()->lockForUpdate()->findOrFail($orderId);
                $kind = $this->expectedKindFor($order->status);

                if ($kind === null) {
                    throw new InvalidArgumentException('Pesanan ini tidak sedang menunggu pembayaran.');
                }

                $latest = $order->payments()
                    ->where('kind', $kind)
                    ->latest('id')
                    ->lockForUpdate()
                    ->first();

                if ($latest && $latest->status === PaymentStatus::Paid) {
                    throw new InvalidArgumentException('Pembayaran untuk tahap ini sudah lunas.');
                }

                if ($latest && $latest->status === PaymentStatus::Expired) {
                    throw new InvalidArgumentException('Batas waktu pembayaran sudah habis.');
                }

                if ($latest && $latest->expires_at && $latest->expires_at->isPast() && $latest->status === PaymentStatus::Pending) {
                    throw new InvalidArgumentException('Batas waktu pembayaran sudah lewat.');
                }

                if ($latest && in_array($latest->status, [PaymentStatus::Pending, PaymentStatus::MenungguVerifikasi], true)) {
                    $oldProofPath = $latest->proof_path;

                    $latest->update([
                        'method' => 'manual',
                        'status' => PaymentStatus::MenungguVerifikasi,
                        'proof_path' => $newProofPath,
                        'reject_reason' => null,
                    ]);

                    return $latest->fresh('order');
                }

                // Jika tagihan sebelumnya ditolak, buat baris payment baru dengan batas waktu asli (atau baru jika kosong).
                $expiresAt = $latest?->expires_at;
                if ($expiresAt && $expiresAt->isPast()) {
                    throw new InvalidArgumentException('Batas waktu pembayaran sudah habis.');
                }

                $amount = match ($kind) {
                    PaymentKind::Dp => $order->dp_amount,
                    PaymentKind::Remaining => $order->remaining_amount,
                    PaymentKind::Full => $order->total,
                };

                return $order->payments()->create([
                    'kind' => $kind,
                    'amount' => $amount,
                    'method' => 'manual',
                    'status' => PaymentStatus::MenungguVerifikasi,
                    'proof_path' => $newProofPath,
                    'expires_at' => $expiresAt ?? $this->defaultExpiryFor($kind),
                ])->load('order');
            });
        } catch (Throwable $e) {
            $this->deletePrivateProof($newProofPath);
            throw $e;
        }

        if ($oldProofPath && $oldProofPath !== $newProofPath) {
            $this->deletePrivateProof($oldProofPath);
        }

        return $payment;
    }

    /**
     * Admin menyetujui bukti pembayaran: payment -> paid, order -> dp_dibayar / lunas.
     */
    public function approve(int $paymentId): Payment
    {
        $orderId = Payment::query()->whereKey($paymentId)->value('order_id');
        if (! $orderId) {
            Payment::query()->findOrFail($paymentId);
        }

        return DB::transaction(function () use ($paymentId, $orderId): Payment {
            // Kunci Order terlebih dahulu (urutan kunci konsisten dengan AdminOrderService agar bebas deadlock).
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $payment = Payment::query()->lockForUpdate()->findOrFail($paymentId);

            if ((int) $payment->order_id !== (int) $order->id) {
                throw new InvalidArgumentException('Pembayaran tidak cocok dengan pesanan.');
            }

            if (! in_array($payment->status, [PaymentStatus::Pending, PaymentStatus::MenungguVerifikasi], true)) {
                throw new InvalidArgumentException("Pembayaran berstatus {$payment->status->label()} tidak dapat diterima.");
            }

            [$targetStatus, $paidColumn] = match ($payment->kind) {
                PaymentKind::Dp => [OrderStatus::DpDibayar, 'paid_dp_at'],
                PaymentKind::Remaining, PaymentKind::Full => [OrderStatus::Lunas, 'paid_full_at'],
            };

            $order->transitionTo($targetStatus);

            $now = now();
            $order->update([$paidColumn => $now]);

            $payment->update([
                'status' => PaymentStatus::Paid,
                'paid_at' => $now,
                'reject_reason' => null,
            ]);

            return $payment->fresh('order');
        });
    }

    /**
     * Admin menolak bukti pembayaran dengan alasan; selama batas waktu belum lewat, buat tagihan baru agar pembeli bisa unggah ulang.
     */
    public function reject(int $paymentId, string $reason): Payment
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new InvalidArgumentException('Alasan penolakan wajib diisi.');
        }

        $orderId = Payment::query()->whereKey($paymentId)->value('order_id');
        if (! $orderId) {
            Payment::query()->findOrFail($paymentId);
        }

        return DB::transaction(function () use ($paymentId, $orderId, $cleanReason): Payment {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $payment = Payment::query()->lockForUpdate()->findOrFail($paymentId);

            if ((int) $payment->order_id !== (int) $order->id) {
                throw new InvalidArgumentException('Pembayaran tidak cocok dengan pesanan.');
            }

            if (! in_array($payment->status, [PaymentStatus::Pending, PaymentStatus::MenungguVerifikasi], true)) {
                throw new InvalidArgumentException("Pembayaran berstatus {$payment->status->label()} tidak dapat ditolak.");
            }

            $payment->update([
                'status' => PaymentStatus::Rejected,
                'reject_reason' => $cleanReason,
            ]);

            // Siapkan tagihan Pending baru dengan batas waktu asli agar pembeli dapat mengunggah ulang bukti yang benar.
            if ($this->expectedKindFor($order->status) === $payment->kind
                && (! $payment->expires_at || $payment->expires_at->isFuture())) {
                $order->payments()->create([
                    'kind' => $payment->kind,
                    'amount' => $payment->amount,
                    'method' => 'manual',
                    'status' => PaymentStatus::Pending,
                    'expires_at' => $payment->expires_at ?? $this->defaultExpiryFor($payment->kind),
                ]);
            }

            return $payment->fresh('order');
        });
    }

    /**
     * Kedaluwarsakan pembayaran Pending yang melewati expires_at secara idempotent.
     * Menjaga pengembalian stok/kuota tidak pernah terjadi dua kali meski dijalankan ulang atau bersinggungan dengan F11.
     */
    public function expireOverdue(): int
    {
        $candidates = Payment::query()
            ->where('status', PaymentStatus::Pending)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->get(['id', 'order_id']);

        $expiredCount = 0;

        foreach ($candidates as $candidate) {
            $didExpire = DB::transaction(function () use ($candidate): bool {
                // Kunci Order dulu baru Payment, konsisten dengan AdminOrderService::cancelOrder().
                $order = Order::query()->with('items')->lockForUpdate()->find($candidate->order_id);
                $payment = Payment::query()->lockForUpdate()->find($candidate->id);

                if (! $order || ! $payment) {
                    return false;
                }

                if ($payment->status !== PaymentStatus::Pending || ! $payment->expires_at || $payment->expires_at->isFuture()) {
                    return false;
                }

                // Jika pembeli sudah memiliki pembayaran lain pada tahap yang sama yang sedang diverifikasi atau sudah lunas, cukup tutup tagihan lama.
                $hasActiveOrPaid = $order->payments()
                    ->where('id', '!=', $payment->id)
                    ->where('kind', $payment->kind)
                    ->whereIn('status', [PaymentStatus::MenungguVerifikasi, PaymentStatus::Paid])
                    ->lockForUpdate()
                    ->exists();

                $payment->update(['status' => PaymentStatus::Expired]);

                if ($hasActiveOrPaid) {
                    return true;
                }

                $targetOrderStatus = match ($order->status) {
                    OrderStatus::MenungguDp, OrderStatus::MenungguPembayaran => OrderStatus::Kedaluwarsa,
                    OrderStatus::MenungguPelunasan => OrderStatus::Dibatalkan,
                    default => null,
                };

                if ($targetOrderStatus !== null && $order->status->canTransitionTo($targetOrderStatus)) {
                    $order->transitionTo($targetOrderStatus);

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
                }

                return true;
            });

            if ($didExpire) {
                $expiredCount++;
            }
        }

        return $expiredCount;
    }

    public function deletePrivateProof(?string $path): void
    {
        if ($path) {
            Storage::disk('local')->delete($path);
        }
    }

    private function expectedKindFor(OrderStatus $status): ?PaymentKind
    {
        return match ($status) {
            OrderStatus::MenungguDp => PaymentKind::Dp,
            OrderStatus::MenungguPelunasan => PaymentKind::Remaining,
            OrderStatus::MenungguPembayaran => PaymentKind::Full,
            default => null,
        };
    }

    private function defaultExpiryFor(PaymentKind $kind): Carbon
    {
        return $kind === PaymentKind::Remaining
            ? now()->addDays(max(1, (int) setting('remaining_expiry_days', 3)))
            : now()->addHours(max(1, (int) setting('dp_expiry_hours', 24)));
    }

    /**
     * Simpan bukti transfer ke storage privat (disk local -> storage/app/private) dalam format WebP tanpa EXIF.
     */
    private function storePrivateProof(UploadedFile $file): string
    {
        if (($limit = ini_parse_quantity(ini_get('memory_limit'))) > 0 && $limit < 512 * 1024 * 1024) {
            ini_set('memory_limit', '512M');
        }

        try {
            $image = ImageManager::usingDriver(Driver::class, autoOrientation: false, decodeAnimation: false)
                ->decodePath($file->getRealPath())
                ->scaleDown(self::MAX_PROOF_SIDE, self::MAX_PROOF_SIDE)
                ->orient()
                ->encode(new WebpEncoder(quality: 82, strip: true));
        } catch (ImageException) {
            throw ValidationException::withMessages(['proof' => 'Bukti transfer tidak bisa dibaca. Coba foto lain, ya.']);
        }

        $path = 'payment-proofs/'.Str::ulid().'.webp';
        Storage::disk('local')->put($path, (string) $image);

        return $path;
    }
}
