<?php

use App\Models\Setting;
use Illuminate\Support\Facades\Route;

if (! function_exists('rupiah')) {
    /** 35000 → "Rp35.000" */
    function rupiah(int|float $angka): string
    {
        return ($angka < 0 ? '-' : '').'Rp'.number_format(abs($angka), 0, ',', '.');
    }
}

if (! function_exists('setting')) {
    /** Ambil pengaturan toko, mis. setting('dp_percent', 50). */
    function setting(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('menu_url')) {
    /** URL menu; "#" bila halamannya belum dibuat. "account" sementara memakai login (sampai F16). */
    function menu_url(string $route): string
    {
        if ($route === 'account' && ! Route::has('account')) {
            return match (true) {
                (bool) auth()->user()?->isAdmin() => route('admin.dashboard'),
                auth()->check() => '#',
                default => route('login'),
            };
        }

        return Route::has($route) ? route($route) : '#';
    }
}
