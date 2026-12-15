<?php

use App\Http\Controllers\Shop\CheckoutSuccessController;
use App\Livewire\Shop\Checkout;
use Illuminate\Support\Facades\Route;

Route::get('/checkout', Checkout::class)->name('checkout');

Route::middleware('signed')
    ->get('/checkout/sukses/{order:code}', CheckoutSuccessController::class)
    ->name('checkout.success');

