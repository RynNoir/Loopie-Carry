<?php

use App\Livewire\Shop\CustomRequestForm;
use App\Livewire\Shop\CustomRequestOffer;
use Illuminate\Support\Facades\Route;

Route::get('/custom', CustomRequestForm::class)->name('custom');

Route::middleware('signed')
    ->get('/custom/penawaran/{customRequest}', CustomRequestOffer::class)
    ->name('custom.offer');
