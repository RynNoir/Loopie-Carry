<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Livewire\Shop\ProductCatalog;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_katalog_menampilkan_produk_aktif_dan_menyembunyikan_nonaktif(): void
    {
        Product::factory()->create(['name' => 'Tas Rajut Aktif', 'is_active' => true]);
        Product::factory()->create(['name' => 'Tas Rajut Draf', 'is_active' => false]);

        $this->get('/katalog')->assertOk()
            ->assertSee('Semua Produk Rajutan')
            ->assertSee('Tas Rajut Aktif')
            ->assertDontSee('Tas Rajut Draf');
    }

    public function test_filter_kategori_dan_tipe_lewat_url_dan_livewire(): void
    {
        $tas = Category::factory()->create(['name' => 'Tas', 'slug' => 'tas', 'icon' => 'kategori-tas', 'sort' => 1]);
        $tumbler = Category::factory()->create(['name' => 'Sarung Tumbler', 'slug' => 'sarung-tumbler', 'icon' => 'kategori-sarung-tumbler', 'sort' => 2]);

        Product::factory()->create(['category_id' => $tas->id, 'name' => 'Mini Bag Preorder', 'type' => ProductType::Preorder]);
        Product::factory()->create(['category_id' => $tas->id, 'name' => 'Tote Ready', 'type' => ProductType::Ready]);
        Product::factory()->create(['category_id' => $tumbler->id, 'name' => 'Tumbler Preorder', 'type' => ProductType::Preorder]);

        $this->get('/katalog?kategori=tas&tipe=preorder')->assertOk()
            ->assertSee('Mini Bag Preorder')
            ->assertDontSee('Tote Ready')
            ->assertDontSee('Tumbler Preorder');

        Livewire::test(ProductCatalog::class)
            ->call('selectCategory', 'tas')
            ->assertSee('Mini Bag Preorder')
            ->assertSee('Tote Ready')
            ->assertDontSee('Tumbler Preorder')
            ->call('selectType', 'ready')
            ->assertSee('Tote Ready')
            ->assertDontSee('Mini Bag Preorder')
            ->call('selectType', 'ready')
            ->assertSee('Mini Bag Preorder');
    }

    public function test_pencarian_dan_reset_filter(): void
    {
        Product::factory()->create(['name' => 'Gantungan Kunci Bunga', 'description' => 'Rajutan benang katun']);
        Product::factory()->create(['name' => 'Kupluk Rajut', 'description' => 'Hangat untuk malam']);

        Livewire::test(ProductCatalog::class)
            ->set('search', 'Bunga')
            ->assertSee('Gantungan Kunci Bunga')
            ->assertDontSee('Kupluk Rajut')
            ->set('search', 'TidakAdaProdukXYZ')
            ->assertSee('Produk yang kamu cari belum ditemukan.')
            ->call('resetFilters')
            ->assertSee('Gantungan Kunci Bunga')
            ->assertSee('Kupluk Rajut');
    }

    public function test_pengurutan_termurah_terbaru_dan_terlaris(): void
    {
        $mahal = Product::factory()->create(['name' => 'Karpet Mahal', 'base_price' => 200000]);
        $murah = Product::factory()->create(['name' => 'Ganci Murah', 'base_price' => 15000]);
        $sedangLaris = Product::factory()->create(['name' => 'Tumbler Terlaris', 'base_price' => 55000]);

        $order = Order::factory()->create();
        $order->items()->create([
            'product_id' => $sedangLaris->id,
            'product_name' => $sedangLaris->name,
            'qty' => 5,
            'unit_price' => 55000,
            'line_total' => 275000,
        ]);

        Livewire::test(ProductCatalog::class)
            ->set('sort', 'termurah')
            ->assertSeeInOrder(['Ganci Murah', 'Tumbler Terlaris', 'Karpet Mahal'])
            ->set('sort', 'terlaris')
            ->assertSeeInOrder(['Tumbler Terlaris', 'Karpet Mahal'])
            ->set('sort', 'terbaru')
            ->assertSeeInOrder(['Tumbler Terlaris', 'Ganci Murah', 'Karpet Mahal']);
    }

    public function test_pagination_bekerja_dan_reset_saat_filter_berubah(): void
    {
        for ($i = 1; $i <= 14; $i++) {
            Product::factory()->create([
                'name' => sprintf('Produk Rajut %02d', $i),
            ]);
        }

        Livewire::test(ProductCatalog::class)
            ->assertSee('Halaman 1 dari 2')
            ->assertSee('Produk Rajut 14')
            ->assertDontSee('Produk Rajut 01')
            ->call('nextPage')
            ->assertSee('Halaman 2 dari 2')
            ->assertSee('Produk Rajut 01')
            ->set('search', 'Produk Rajut 14')
            ->assertSee('Produk Rajut 14');
    }

    public function test_tautan_katalog_dari_beranda_aktif(): void
    {
        $category = Category::factory()->create(['name' => 'Tas', 'slug' => 'tas', 'icon' => 'kategori-tas']);
        Product::factory()->create(['category_id' => $category->id, 'is_featured' => true]);

        $this->get('/')->assertOk()
            ->assertSee(route('catalog'))
            ->assertSee(route('catalog', ['kategori' => 'tas']));
    }
}
