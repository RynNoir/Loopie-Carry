<?php

use App\Livewire\Admin\GalleryIndex;
use Illuminate\Support\Facades\Route;

Route::get('/gallery', GalleryIndex::class)->name('gallery.index');
