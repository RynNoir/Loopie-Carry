<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;

/**
 * Layanan pelacakan pesanan tamu dengan verifikasi kode + nomor HP dan rate limit per IP (F13).
 */
class OrderTrackingService
{
    public const MAX_ATTEMPTS_PER_MINUTE = 10;

    public const NOT_FOUND_MESSAGE = 'Pesanan tidak ditemukan. Periksa kembali kode pesanan dan nomor HP Anda.';

    public function __construct(
        private readonly PaymentService $payments,
    ) {}

    /**
     * Normalisasi nomor HP ke bentuk kanonik 62... (menghapus spasi, tanda hubung, dan simbol +).
     */
    public function normalizePhone(string $phone): string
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

    public function normalizeCode(string $code): string
    {
        return strtoupper(ltrim(trim($code), '#'));
    }

    /**
     * Cari pesanan berdasarkan kode persis dan kecocokan nomor HP kanonik.
     * Gagal maupun berhasil sama-sama dihitung ke rate limit per IP.
     *
     * @return array{found: bool, rate_limited: bool, message: ?string, order: ?Order}
     */
    public function lookup(string $code, string $phone, string $ip): array
    {
        $rateKey = 'order-tracking:'.($ip !== '' ? $ip : 'unknown');

        if (RateLimiter::tooManyAttempts($rateKey, self::MAX_ATTEMPTS_PER_MINUTE)) {
            $seconds = max(1, RateLimiter::availableIn($rateKey));

            return [
                'found' => false,
                'rate_limited' => true,
                'message' => "Terlalu banyak percobaan pencarian. Coba lagi dalam {$seconds} detik.",
                'order' => null,
            ];
        }

        RateLimiter::hit($rateKey, 60);

        $normalizedCode = $this->normalizeCode($code);
        $canonicalInputPhone = $this->normalizePhone($phone);

        if ($normalizedCode === '' || $canonicalInputPhone === '') {
            return [
                'found' => false,
                'rate_limited' => false,
                'message' => self::NOT_FOUND_MESSAGE,
                'order' => null,
            ];
        }

        $order = Order::query()
            ->with(['items', 'payments' => fn ($query) => $query->latest('id')])
            ->where('code', $normalizedCode)
            ->first();

        if (! $order) {
            return [
                'found' => false,
                'rate_limited' => false,
                'message' => self::NOT_FOUND_MESSAGE,
                'order' => null,
            ];
        }

        $canonicalOrderPhone = $this->normalizePhone((string) $order->guest_phone);

        if ($canonicalOrderPhone === '' || ! hash_equals($canonicalOrderPhone, $canonicalInputPhone)) {
            return [
                'found' => false,
                'rate_limited' => false,
                'message' => self::NOT_FOUND_MESSAGE,
                'order' => null,
            ];
        }

        return [
            'found' => true,
            'rate_limited' => false,
            'message' => null,
            'order' => $order,
        ];
    }

    /**
     * Ambil pesanan terverifikasi ulang berdasarkan ID dan kecocokan HP kanonik yang tersimpan.
     */
    public function findVerified(int $orderId, string $canonicalPhone): ?Order
    {
        if ($canonicalPhone === '') {
            return null;
        }

        $order = Order::query()
            ->with(['items', 'payments' => fn ($query) => $query->latest('id')])
            ->find($orderId);

        if (! $order) {
            return null;
        }

        $orderPhone = $this->normalizePhone((string) $order->guest_phone);

        if ($orderPhone === '' || ! hash_equals($orderPhone, $canonicalPhone)) {
            return null;
        }

        return $order;
    }

    /**
     * Susun data tampilan pelacakan tanpa mengekspos data pribadi (alamat/HP/email) maupun file bukti privat.
     *
     * @return array{
     *     timeline: list<array{label: string, description: string, timestamp: ?string, state: string}>,
     *     result_photo_url: ?string,
     *     active_payment: ?Payment,
     *     can_pay: bool,
     *     pay_button_label: ?string
     * }
     */
    public function present(Order $order): array
    {
        $activePayment = $this->payments->activePaymentFor($order);
        $canPay = $this->canPay($order, $activePayment);

        return [
            'timeline' => $this->timeline($order),
            'result_photo_url' => $this->publicResultPhotoUrl($order),
            'active_payment' => $activePayment,
            'can_pay' => $canPay,
            'pay_button_label' => $canPay ? $this->payButtonLabel($order, $activePayment) : null,
        ];
    }

    /**
     * Peta status → daftar langkah timeline untuk Ready Stock dan Pre-order/Custom.
     * Seluruh OrderStatus dipetakan di sini agar tidak ada status yang kehilangan tampilan.
     *
     * @return list<array{label: string, description: string, timestamp: ?string, state: string}>
     */
    public function timeline(Order $order): array
    {
        return $order->type->usesDownPayment()
            ? $this->downPaymentTimeline($order)
            : $this->readyTimeline($order);
    }

    private function canPay(Order $order, ?Payment $activePayment): bool
    {
        $payableOrderStatus = in_array($order->status, [
            OrderStatus::MenungguDp,
            OrderStatus::MenungguPelunasan,
            OrderStatus::MenungguPembayaran,
        ], true);

        if (! $payableOrderStatus || $activePayment === null) {
            return false;
        }

        if (! in_array($activePayment->status, [
            PaymentStatus::Pending,
            PaymentStatus::MenungguVerifikasi,
            PaymentStatus::Rejected,
        ], true)) {
            return false;
        }

        if ($activePayment->status === PaymentStatus::MenungguVerifikasi) {
            return true;
        }

        return ! $activePayment->expires_at || $activePayment->expires_at->isFuture();
    }

    private function payButtonLabel(Order $order, Payment $activePayment): string
    {
        if ($activePayment->status === PaymentStatus::MenungguVerifikasi) {
            return 'Lihat Status Verifikasi';
        }

        return match ($order->status) {
            OrderStatus::MenungguDp => 'Bayar DP Sekarang',
            OrderStatus::MenungguPelunasan => 'Bayar Pelunasan',
            default => 'Bayar Sekarang',
        };
    }

    private function publicResultPhotoUrl(Order $order): ?string
    {
        $path = trim((string) ($order->result_photo_path ?? ''));
        if ($path === '' || str_contains($path, '..') || str_starts_with($path, 'payment-proofs/')) {
            return null;
        }

        return Storage::disk('public')->url($path);
    }

    /**
     * @return list<array{label: string, description: string, timestamp: ?string, state: string}>
     */
    private function downPaymentTimeline(Order $order): array
    {
        $steps = [
            [
                'label' => 'Pesanan Dibuat',
                'description' => 'Pesanan tercatat dan menunggu pembayaran DP.',
                'timestamp' => $this->formatTimestamp($order->created_at),
            ],
            [
                'label' => 'DP Dibayar',
                'description' => 'Pembayaran DP telah dikonfirmasi.',
                'timestamp' => $this->formatTimestamp($order->paid_dp_at),
            ],
            [
                'label' => 'Diproduksi',
                'description' => 'Pesanan rajutan sedang dikerjakan.',
                'timestamp' => null,
            ],
            [
                'label' => 'Foto Hasil Dikirim',
                'description' => 'Foto hasil rajutan sudah diunggah admin.',
                'timestamp' => null,
            ],
            [
                'label' => 'Pelunasan',
                'description' => 'Pembayaran sisa produk dan ongkos kirim.',
                'timestamp' => $this->formatTimestamp($order->paid_full_at),
            ],
            [
                'label' => 'Dikemas',
                'description' => 'Pesanan sedang dikemas untuk pengiriman.',
                'timestamp' => null,
            ],
            [
                'label' => 'Dikirim',
                'description' => 'Paket sudah diserahkan ke kurir.',
                'timestamp' => $this->formatTimestamp($order->shipped_at),
            ],
            [
                'label' => 'Selesai',
                'description' => 'Pesanan telah diterima dengan baik.',
                'timestamp' => $this->formatTimestamp($order->completed_at),
            ],
        ];

        $statusStepMap = [
            OrderStatus::MenungguDp->value => ['current' => 0, 'all_done' => false],
            OrderStatus::DpDibayar->value => ['current' => 1, 'all_done' => false],
            OrderStatus::Diproduksi->value => ['current' => 2, 'all_done' => false],
            OrderStatus::FotoHasilDikirim->value => ['current' => 3, 'all_done' => false],
            OrderStatus::MenungguPelunasan->value => ['current' => 4, 'all_done' => false],
            OrderStatus::Lunas->value => ['current' => 4, 'all_done' => false],
            OrderStatus::Dikemas->value => ['current' => 5, 'all_done' => false],
            OrderStatus::Dikirim->value => ['current' => 6, 'all_done' => false],
            OrderStatus::Selesai->value => ['current' => 7, 'all_done' => true],
        ];

        if (isset($statusStepMap[$order->status->value])) {
            $config = $statusStepMap[$order->status->value];

            return $this->applySequentialStates($steps, $config['current'], $config['all_done']);
        }

        // Status terminal pembatalan/kedaluwarsa pada Pre-order/Custom.
        $doneUntil = match (true) {
            $order->shipped_at !== null => 6,
            $order->paid_full_at !== null => 4,
            $order->result_photo_path !== null => 3,
            $order->paid_dp_at !== null => 1,
            default => 0,
        };

        return $this->appendTerminalStep($steps, $doneUntil, $order->status);
    }

    /**
     * @return list<array{label: string, description: string, timestamp: ?string, state: string}>
     */
    private function readyTimeline(Order $order): array
    {
        $steps = [
            [
                'label' => 'Pesanan Dibuat',
                'description' => 'Pesanan tercatat dan menunggu pembayaran.',
                'timestamp' => $this->formatTimestamp($order->created_at),
            ],
            [
                'label' => 'Pembayaran Lunas',
                'description' => 'Pembayaran penuh telah dikonfirmasi.',
                'timestamp' => $this->formatTimestamp($order->paid_full_at),
            ],
            [
                'label' => 'Dikemas',
                'description' => 'Pesanan sedang dikemas untuk pengiriman.',
                'timestamp' => null,
            ],
            [
                'label' => 'Dikirim',
                'description' => 'Paket sudah diserahkan ke kurir.',
                'timestamp' => $this->formatTimestamp($order->shipped_at),
            ],
            [
                'label' => 'Selesai',
                'description' => 'Pesanan telah diterima dengan baik.',
                'timestamp' => $this->formatTimestamp($order->completed_at),
            ],
        ];

        $statusStepMap = [
            OrderStatus::MenungguPembayaran->value => ['current' => 0, 'all_done' => false],
            OrderStatus::Lunas->value => ['current' => 1, 'all_done' => false],
            OrderStatus::Dikemas->value => ['current' => 2, 'all_done' => false],
            OrderStatus::Dikirim->value => ['current' => 3, 'all_done' => false],
            OrderStatus::Selesai->value => ['current' => 4, 'all_done' => true],
        ];

        if (isset($statusStepMap[$order->status->value])) {
            $config = $statusStepMap[$order->status->value];

            return $this->applySequentialStates($steps, $config['current'], $config['all_done']);
        }

        // Status terminal pembatalan/kedaluwarsa pada Ready Stock.
        $doneUntil = match (true) {
            $order->shipped_at !== null => 3,
            $order->paid_full_at !== null => 1,
            default => 0,
        };

        return $this->appendTerminalStep($steps, $doneUntil, $order->status);
    }

    /**
     * @param  list<array{label: string, description: string, timestamp: ?string}>  $steps
     * @return list<array{label: string, description: string, timestamp: ?string, state: string}>
     */
    private function applySequentialStates(array $steps, int $currentIndex, bool $allDone): array
    {
        $result = [];

        foreach ($steps as $index => $step) {
            $state = match (true) {
                $allDone || $index < $currentIndex => 'done',
                $index === $currentIndex => 'current',
                default => 'upcoming',
            };

            $result[] = array_merge($step, ['state' => $state]);
        }

        return $result;
    }

    /**
     * @param  list<array{label: string, description: string, timestamp: ?string}>  $steps
     * @return list<array{label: string, description: string, timestamp: ?string, state: string}>
     */
    private function appendTerminalStep(array $steps, int $doneUntil, OrderStatus $status): array
    {
        $result = [];

        foreach (array_slice($steps, 0, $doneUntil + 1) as $step) {
            $result[] = array_merge($step, ['state' => 'done']);
        }

        $result[] = [
            'label' => $status->label(),
            'description' => $status === OrderStatus::Kedaluwarsa
                ? 'Batas waktu pembayaran telah berakhir.'
                : 'Pesanan ini telah dibatalkan.',
            'timestamp' => null,
            'state' => 'danger',
        ];

        return $result;
    }

    private function formatTimestamp(mixed $timestamp): ?string
    {
        if ($timestamp === null) {
            return null;
        }

        return $timestamp->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i').' WIB';
    }
}
