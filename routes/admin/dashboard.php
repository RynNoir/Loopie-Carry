<?php

use App\Livewire\Admin\DashboardIndex;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardIndex::class)->name('dashboard');
