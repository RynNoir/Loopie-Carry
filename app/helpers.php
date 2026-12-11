<?php

use App\Models\Setting;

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
