<?php

use App\Livewire\Admin\OrderDetail;
use App\Livewire\Admin\OrdersIndex;
use App\Livewire\Admin\ShipmentsIndex;
use Illuminate\Support\Facades\Route;

Route::get('/orders', OrdersIndex::class)->name('orders.index');
Route::get('/orders/{order}', OrderDetail::class)->name('orders.show');
Route::get('/shipments', ShipmentsIndex::class)->name('shipments.index');
