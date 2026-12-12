<?php

use App\Livewire\Admin\SettingsIndex;
use Illuminate\Support\Facades\Route;

Route::get('/settings', SettingsIndex::class)->name('settings.index');
