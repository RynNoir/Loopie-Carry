<?php

use App\Livewire\Shop\Account\AddressBook;
use App\Livewire\Shop\Account\CustomRequestsIndex;
use App\Livewire\Shop\Account\OrderDetail;
use App\Livewire\Shop\Account\OrdersIndex;
use App\Livewire\Shop\Account\Profile;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function (): void {
    Route::get('/akun', Profile::class)->name('account');
    Route::get('/akun/alamat', AddressBook::class)->name('account.addresses');
    Route::get('/akun/pesanan', OrdersIndex::class)->name('account.orders');
    Route::get('/akun/pesanan/{order:code}', OrderDetail::class)->name('account.orders.show');
    Route::get('/akun/custom', CustomRequestsIndex::class)->name('account.custom-requests');
});
