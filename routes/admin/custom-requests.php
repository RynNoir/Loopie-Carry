<?php

use App\Livewire\Admin\CustomRequestDetail;
use App\Livewire\Admin\CustomRequestsIndex;
use Illuminate\Support\Facades\Route;

Route::get('/custom-requests', CustomRequestsIndex::class)->name('custom-requests.index');
Route::get('/custom-requests/{customRequest}', CustomRequestDetail::class)->name('custom-requests.show');
