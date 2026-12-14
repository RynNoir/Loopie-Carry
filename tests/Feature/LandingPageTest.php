<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Models\Category;
use App\Models\GalleryItem;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_beranda_tampil_dengan_layout_dan_section_utama(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Rajutan Handmade, Dibuat Khusus Untukmu.')
            ->assertSee('Temukan Favoritmu')
            ->assertSee('Produk Favorit')
            ->assertSee('Punya Desain Impian?')
            ->assertSee('Kenapa Loopie Carry?')
            ->assertSee('Kata Mereka')
            ->assertSee('Handmade, Unique, Made for You.')
            ->assertSee('favicon.svg')
            ->assertSee('<meta name="description"', false);
    }

    public function test_beranda_menampilkan_kategori_produk_unggulan_dan_galeri_dari_database(): void
    {
        $category = Category::factory()->create([
            'name' => 'Sarung Tumbler',
            'slug' => 'sarung-tumbler',
            'icon' => 'kategori-sarung-tumbler',
            'sort' => 1,
        ]);

        $featured = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Sarung Tumbler Rajut Jinjing',
            'base_price' => 55000,
            'type' => ProductType::Preorder,
            'is_active' => true,
            'is_featured' => true,
        ]);
        $featured->images()->create(['path' => 'products/tumbler.webp', 'sort' => 1]);

        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Produk Nonaktif Rahasia',
            'is_active' => false,
            'is_featured' => true,
        ]);

        GalleryItem::create([
            'title' => 'Custom Shoulder Bag — Kak Tania',
            'path' => 'gallery/tania.webp',
            'sort' => 1,
        ]);

        $this->get('/')->assertOk()
            ->assertSee('Sarung Tumbler')
            ->assertSee('Sarung Tumbler Rajut Jinjing')
            ->assertSee('Rp55.000')
            ->assertSee('Pre-order')
            ->assertSee('Dibuat dengan Sepenuh Hati')
            ->assertSee('Custom Shoulder Bag — Kak Tania')
            ->assertDontSee('Produk Nonaktif Rahasia');
    }

    public function test_section_galeri_disembunyikan_saat_kosong(): void
    {
        $this->get('/')->assertOk()
            ->assertDontSee('Dibuat dengan Sepenuh Hati');
    }

    public function test_persentase_dp_mengikuti_settings(): void
    {
        Setting::set('dp_percent', 30);

        $this->get('/')->assertOk()
            ->assertSee('Bayar DP 30%');
    }

    public function test_produk_fallback_jika_belum_ada_yang_unggulan(): void
    {
        Product::factory()->create([
            'name' => 'Gantungan Kunci Bunga',
            'base_price' => 15000,
            'type' => ProductType::Ready,
            'is_active' => true,
            'is_featured' => false,
        ]);

        $this->get('/')->assertOk()
            ->assertSee('Gantungan Kunci Bunga')
            ->assertSee('Rp15.000');
    }

    public function test_tautan_route_opsional_aktif_bila_route_sudah_ada(): void
    {
        $category = Category::factory()->create(['slug' => 'tas', 'name' => 'Tas', 'icon' => 'kategori-tas']);
        Product::factory()->create(['category_id' => $category->id, 'slug' => 'mini-bag', 'is_featured' => true]);

        if (! Route::has('catalog')) {
            Route::get('/katalog-uji', fn () => 'ok')->name('catalog');
        }

        if (! Route::has('product.show')) {
            Route::get('/produk-uji/{slug}', fn () => 'ok')->name('product.show');
        }

        Route::getRoutes()->refreshNameLookups();

        $this->get('/')->assertOk()
            ->assertSee(route('catalog', ['kategori' => 'tas']))
            ->assertSee(route('product.show', 'mini-bag'));
    }
}
