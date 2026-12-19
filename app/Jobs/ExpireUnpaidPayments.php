<?php

namespace App\Jobs;

use App\Services\PaymentService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Menandai tagihan pembayaran yang melewati batas waktu sebagai kedaluwarsa dan memulihkan stok/kuota.
 */
class ExpireUnpaidPayments implements ShouldQueue
{
    use Queueable;

    public function handle(PaymentService $payments): void
    {
        $payments->expireOverdue();
    }
}
