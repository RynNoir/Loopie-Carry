<?php

use App\Livewire\Shop\ProductCatalog;
use Illuminate\Support\Facades\Route;

Route::get('/katalog', ProductCatalog::class)->name('catalog');
