<?php

use App\Livewire\Shop\ManualPayment;
use Illuminate\Support\Facades\Route;

Route::get('/bayar/{order:code}', ManualPayment::class)->name('payment.show');
