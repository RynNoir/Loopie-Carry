<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\Storage;

/** Gambar pengganti sampai foto asli dari mitra tersedia. */
class Placeholder
{
    public static function image(string $icon): string
    {
        $path = "placeholder/{$icon}.svg";
        $source = file_get_contents(resource_path("svg/icons/{$icon}.svg"));
        $inner = preg_replace('/^.*?<svg[^>]*>|<\/svg>.*$/s', '', $source);

        Storage::disk('public')->put($path, '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 800" width="800" height="800">'
            .'<rect width="800" height="800" fill="#F2DCD6"/>'
            .'<g transform="translate(220 220) scale(15)" color="#48121D" fill="none" stroke="#48121D" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'
            .$inner.'</g></svg>');

        return $path;
    }
}
