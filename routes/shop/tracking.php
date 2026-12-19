<?php

use App\Livewire\Shop\OrderTracking;
use Illuminate\Support\Facades\Route;

Route::get('/lacak', OrderTracking::class)->name('tracking');
