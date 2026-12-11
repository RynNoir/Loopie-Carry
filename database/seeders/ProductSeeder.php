<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Produk contoh sampai docs/data-mitra.md terisi. */
class ProductSeeder extends Seeder
{
    /** Nilai opsi: nama => [warna hex, harga tambahan] */
    private const WARNA = ['Pink' => ['#E8B4B8', 0], 'Cream' => ['#F3E5D0', 0], 'Sage' => ['#A8B89A', 0], 'Burgundy' => ['#48121D', 0]];

    public function run(): void
    {
        $ukuranTumbler = ['500ml' => [null, 0], '750ml' => [null, 5000], '1L' => [null, 10000]];
        $tali = ['Tali Pendek' => [null, 0], 'Tali Panjang / Selempang' => [null, 5000]];
        $kepala = ['Dewasa' => [null, 0], 'Anak' => [null, 0]];

        // kategori, nama, tipe, harga, stok, estimasi, berat, dimensi, unggulan, opsi
        $products = [
            ['gantungan-kunci', 'Gantungan Kunci Bunga', 'ready', 15000, 25, [1, 2], 20, [8, 6, 3], true, []],
            ['gantungan-kunci', 'Gantungan Kunci Beruang', 'ready', 18000, 12, [1, 2], 25, [9, 6, 4], false, ['Warna' => self::WARNA]],
            ['sarung-tumbler', 'Sarung Tumbler Rajut Jinjing', 'preorder', 55000, 0, [4, 7], 120, [22, 10, 10], true, ['Warna' => self::WARNA, 'Ukuran' => $ukuranTumbler, 'Model Jinjingan' => $tali]],
            ['sarung-tumbler', 'Sarung Tumbler Polos', 'preorder', 45000, 0, [4, 7], 100, [20, 9, 9], false, ['Warna' => self::WARNA, 'Ukuran' => $ukuranTumbler]],
            ['tas', 'Mini Crochet Bag', 'preorder', 85000, 0, [7, 14], 300, [24, 18, 8], true, ['Warna' => self::WARNA, 'Tali' => $tali]],
            ['tas', 'Tas Bahu Motif Khusus', 'custom', 150000, 0, [7, 14], 450, [32, 26, 10], false, []],
            ['kupluk-peci', 'Kupluk Rajut Ribbed', 'preorder', 65000, 0, [5, 7], 110, [22, 20, 4], false, ['Warna' => self::WARNA, 'Ukuran' => $kepala]],
            ['kupluk-peci', 'Peci Rajut Klasik', 'preorder', 50000, 0, [5, 7], 80, [18, 16, 8], false, ['Warna' => self::WARNA, 'Ukuran' => $kepala]],
            ['sarung-kipas', 'Sarung Kipas Rajut', 'preorder', 35000, 0, [4, 7], 60, [16, 9, 4], true, ['Warna' => self::WARNA]],
            ['sarung-kipas', 'Sarung Kipas Serut', 'ready', 40000, 8, [1, 2], 65, [17, 10, 4], false, []],
            ['karpet-bunga', 'Karpet Bunga Meja', 'preorder', 120000, 0, [14, 21], 500, [40, 40, 4], false, ['Warna' => self::WARNA]],
            ['karpet-bunga', 'Karpet Bunga Besar', 'custom', 350000, 0, [14, 21], 1800, [60, 40, 20], false, []],
        ];

        foreach ($products as [$category, $name, $type, $price, $stock, $days, $weight, $size, $featured, $options]) {
            $product = Product::create([
                'category_id' => Category::where('slug', $category)->value('id'),
                'name' => $name,
                'slug' => Str::slug($name),
                'description' => "{$name} dirajut tangan satu per satu dengan benang katun lembut.",
                'care_info' => "Cuci manual dengan air dingin dan sabun lembut.\nJangan diperas terlalu kuat.\nKeringkan di tempat teduh.",
                'base_price' => $price,
                'type' => $type,
                'stock' => $stock,
                'estimate_days_min' => $days[0],
                'estimate_days_max' => $days[1],
                'weight_gram' => $weight,
                'length_cm' => $size[0],
                'width_cm' => $size[1],
                'height_cm' => $size[2],
                'is_featured' => $featured,
            ]);

            $product->images()->create(['path' => Placeholder::image("kategori-{$category}"), 'sort' => 1]);

            foreach (array_keys($options) as $i => $optionName) {
                $option = $product->options()->create(['name' => $optionName, 'sort' => $i + 1]);
                $sort = 0;

                foreach ($options[$optionName] as $value => [$hex, $extra]) {
                    $option->values()->create(['value' => $value, 'color_hex' => $hex, 'extra_price' => $extra, 'sort' => ++$sort]);
                }
            }
        }
    }
}
