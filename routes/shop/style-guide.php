<?php

use Illuminate\Support\Facades\Route;

// Contoh semua komponen. Hanya di lokal; dihapus di F15.
if (app()->environment('local', 'testing')) {
    Route::view('/style-guide', 'shop.style-guide')->name('style-guide');
}
