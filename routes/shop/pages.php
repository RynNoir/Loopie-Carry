<?php

use App\Http\Controllers\Shop\PageController;
use Illuminate\Support\Facades\Route;

Route::get('/faq-kebijakan', [PageController::class, 'faq'])->name('faq');
Route::get('/galeri', [PageController::class, 'gallery'])->name('gallery');
Route::get('/tentang', [PageController::class, 'about'])->name('about');
