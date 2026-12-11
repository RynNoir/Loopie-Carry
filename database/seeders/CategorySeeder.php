<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public const NAMES = ['Gantungan Kunci', 'Sarung Tumbler', 'Tas', 'Kupluk & Peci', 'Sarung Kipas', 'Karpet Bunga'];

    public function run(): void
    {
        foreach (self::NAMES as $i => $name) {
            $slug = Str::slug(str_replace('&', '', $name));

            // "icon" = nama file di resources/svg/icons/.
            Category::firstOrCreate(['slug' => $slug], ['name' => $name, 'icon' => "kategori-{$slug}", 'sort' => $i + 1]);
        }
    }
}
