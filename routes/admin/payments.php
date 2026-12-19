<?php

use App\Http\Controllers\Admin\PaymentProofController;
use App\Livewire\Admin\PaymentsIndex;
use Illuminate\Support\Facades\Route;

Route::get('/payments', PaymentsIndex::class)->name('payments.index');
Route::get('/payments/{payment}/proof', PaymentProofController::class)->name('payments.proof');
