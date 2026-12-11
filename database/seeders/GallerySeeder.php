<?php

namespace Database\Seeders;

use App\Models\GalleryItem;
use Illuminate\Database\Seeder;

class GallerySeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['Custom Shoulder Bag — Kak Tania', 'kategori-tas'],
            ['Set Tumbler & Pouch — Kak Dinda', 'kategori-sarung-tumbler'],
            ['Karpet Bunga Meja — Kak Sasa', 'kategori-karpet-bunga'],
            ['Gantungan Kunci Wisuda — Kak Alya', 'kategori-gantungan-kunci'],
        ];

        foreach ($items as $i => [$title, $icon]) {
            GalleryItem::create(['title' => $title, 'path' => Placeholder::image($icon), 'sort' => $i + 1]);
        }
    }
}
