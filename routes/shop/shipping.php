<?php

use App\Http\Controllers\Shop\ShippingController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:30,1,shipping-destinations')
    ->get('/ongkir/tujuan', [ShippingController::class, 'destinations'])
    ->name('shipping.destinations');

Route::middleware('throttle:20,1,shipping-cost')
    ->post('/ongkir/cek', [ShippingController::class, 'cost'])
    ->name('shipping.cost');
