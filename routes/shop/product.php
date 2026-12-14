<?php

use App\Http\Controllers\Shop\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/produk/{slug}', ProductController::class)->name('product.show');
