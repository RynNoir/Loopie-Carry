<?php

use App\Livewire\Admin\CategoriesIndex;
use Illuminate\Support\Facades\Route;

Route::get('/categories', CategoriesIndex::class)->name('categories.index');
