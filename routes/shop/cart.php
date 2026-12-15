<?php

use App\Livewire\Shop\Cart;
use Illuminate\Support\Facades\Route;

Route::get('/keranjang', Cart::class)->name('cart');
