<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;

class CheckoutSuccessController extends Controller
{
    public function __invoke(Order $order): View
    {
        $order->load(['items', 'payments' => fn ($q) => $q->latest('id')]);
        $payment = $order->payments->first();
        $banks = setting('bank_accounts', []);
        $qrisPath = setting('qris_image');

        return view('shop.checkout-success', [
            'order' => $order,
            'payment' => $payment,
            'banks' => is_array($banks) ? $banks : [],
            'qrisUrl' => is_string($qrisPath) && $qrisPath !== '' ? Storage::disk('public')->url($qrisPath) : null,
            'dpPercent' => (int) setting('dp_percent', 50),
        ]);
    }
}

