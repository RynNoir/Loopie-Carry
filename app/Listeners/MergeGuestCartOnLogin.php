<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\CartService;
use Illuminate\Auth\Events\Login;

/**
 * Menggabungkan keranjang session tamu ke keranjang akun pelanggan saat login.
 */
class MergeGuestCartOnLogin
{
    public function __construct(
        private readonly CartService $cart,
    ) {}

    public function handle(Login $event): void
    {
        if ($event->user instanceof User) {
            $this->cart->mergeGuestCartIntoUser($event->user);
        }
    }
}
