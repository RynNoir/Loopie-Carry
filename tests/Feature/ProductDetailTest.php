<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Livewire\Shop\ProductOptionPicker;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class ProductDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_detail_produk_preorder_tampil_dengan_estimasi_dan_dp(): void
    {
        Setting::set('dp_percent', 50);

        $category = Category::factory()->create(['name' => 'Sarung Tumbler', 'slug' => 'sarung-tumbler']);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Sarung Tumbler Rajut Jinjing',
            'slug' => 'sarung-tumbler-rajut-jinjing',
            'base_price' => 55000,
            'type' => ProductType::Preorder,
            'estimate_days_min' => 4,
            'estimate_days_max' => 7,
            'is_active' => true,
        ]);
        $product->images()->create(['path' => 'products/tumbler-1.webp', 'sort' => 1]);
        $product->images()->create(['path' => 'products/tumbler-2.webp', 'sort' => 2]);

        $this->get('/produk/sarung-tumbler-rajut-jinjing')->assertOk()
            ->assertSee('Sarung Tumbler Rajut Jinjing')
            ->assertSee('Pre-order')
            ->assertSee('Rp55.000')
            ->assertSee('Estimasi pengerjaan 4–7 hari · DP 50%')
            ->assertSee('Tambah ke Keranjang')
            ->assertDontSee('Menu bawah');
    }

    public function test_produk_nonaktif_mengembalikan_404(): void
    {
        Product::factory()->create([
            'slug' => 'produk-draf',
            'is_active' => false,
        ]);

        $this->get('/produk/produk-draf')->assertNotFound();
    }

    public function test_produk_ready_dan_custom_menampilkan_info_dan_tombol_yang_sesuai(): void
    {
        $ready = Product::factory()->create([
            'name' => 'Ganci Bunga',
            'slug' => 'ganci-bunga',
            'type' => ProductType::Ready,
            'stock' => 10,
        ]);
        $custom = Product::factory()->create([
            'name' => 'Tas Motif Khusus',
            'slug' => 'tas-motif-khusus',
            'type' => ProductType::Custom,
            'estimate_days_min' => 7,
            'estimate_days_max' => 14,
        ]);

        $this->get(route('product.show', $ready->slug))->assertOk()
            ->assertSee('Stok tersedia (10 pcs)')
            ->assertSee('Tambah ke Keranjang');

        $this->get(route('product.show', $custom->slug))->assertOk()
            ->assertSee('Estimasi pengerjaan 7–14 hari')
            ->assertSee('Ajukan Custom')
            ->assertDontSee('Tambah ke Keranjang');
    }

    public function test_pilihan_opsi_mengubah_total_harga_realtime_sesuai_pricing_service(): void
    {
        $product = Product::factory()->create([
            'base_price' => 55000,
            'type' => ProductType::Preorder,
        ]);

        $warna = $product->options()->create(['name' => 'Warna', 'sort' => 1]);
        $pink = $warna->values()->create(['value' => 'Pink', 'color_hex' => '#E8B4B8', 'extra_price' => 0, 'sort' => 1]);

        $ukuran = $product->options()->create(['name' => 'Ukuran', 'sort' => 2]);
        $ukuran750 = $ukuran->values()->create(['value' => '750ml', 'extra_price' => 5000, 'sort' => 1]);

        $tali = $product->options()->create(['name' => 'Model Jinjingan', 'sort' => 3]);
        $taliPanjang = $tali->values()->create(['value' => 'Tali Panjang', 'extra_price' => 10000, 'sort' => 1]);

        Livewire::test(ProductOptionPicker::class, ['product' => $product])
            ->assertSee('Rp55.000')
            ->call('selectOption', $warna->id, $pink->id)
            ->assertSee('Rp55.000')
            ->call('selectOption', $ukuran->id, $ukuran750->id)
            ->assertSee('Rp60.000')
            ->call('selectOption', $tali->id, $taliPanjang->id)
            ->assertSee('Rp70.000')
            ->assertSee('DP 50%:')
            ->assertSee('Rp35.000');
    }

    public function test_wajib_pilih_semua_grup_opsi_sebelum_tambah_ke_keranjang(): void
    {
        $product = Product::factory()->create(['type' => ProductType::Preorder]);
        $warna = $product->options()->create(['name' => 'Warna', 'sort' => 1]);
        $pink = $warna->values()->create(['value' => 'Pink', 'color_hex' => '#E8B4B8', 'extra_price' => 0, 'sort' => 1]);
        $ukuran = $product->options()->create(['name' => 'Ukuran', 'sort' => 2]);
        $ukuran500 = $ukuran->values()->create(['value' => '500ml', 'extra_price' => 0, 'sort' => 1]);

        Livewire::test(ProductOptionPicker::class, ['product' => $product])
            ->call('addToCart')
            ->assertSet('missingOptionId', $warna->id)
            ->assertSee('Pilih Warna dulu, ya.')
            ->assertDispatched('scroll-to-option', optionId: $warna->id)
            ->assertNotDispatched('cart-item-validated')
            ->call('selectOption', $warna->id, $pink->id)
            ->call('addToCart')
            ->assertSet('missingOptionId', $ukuran->id)
            ->assertSee('Pilih Ukuran dulu, ya.')
            ->call('selectOption', $ukuran->id, $ukuran500->id)
            ->call('addToCart')
            ->assertSet('missingOptionId', null)
            ->assertDispatched('cart-item-validated');
    }

    public function test_opsi_dari_produk_lain_ditolak(): void
    {
        $productA = Product::factory()->create();
        $productB = Product::factory()->create();
        $optionB = $productB->options()->create(['name' => 'Warna', 'sort' => 1]);
        $valB = $optionB->values()->create(['value' => 'Sage', 'extra_price' => 0, 'sort' => 1]);

        $this->expectException(InvalidArgumentException::class);

        Livewire::test(ProductOptionPicker::class, ['product' => $productA])
            ->call('selectOption', $optionB->id, $valB->id);
    }

    public function test_tautan_detail_produk_aktif_dari_katalog_dan_beranda(): void
    {
        $product = Product::factory()->create([
            'name' => 'Mini Crochet Bag',
            'slug' => 'mini-crochet-bag',
            'is_featured' => true,
        ]);

        $url = route('product.show', $product->slug);

        $this->get('/')->assertOk()->assertSee($url);
        $this->get('/katalog')->assertOk()->assertSee($url);
    }
}
