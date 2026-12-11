<?php

use App\Livewire\Admin\ProductsForm;
use App\Livewire\Admin\ProductsIndex;
use Illuminate\Support\Facades\Route;

Route::get('/products', ProductsIndex::class)->name('products.index');
Route::get('/products/create', ProductsForm::class)->name('products.create');
Route::get('/products/{product}/edit', ProductsForm::class)->name('products.edit');
