<?php

namespace Tests\Feature;

use App\Livewire\Shop\ProductOptionPicker;
use App\Models\GalleryItem;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;
use Tests\TestCase;

class InfoPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_faq_mengambil_angka_dinamis_dari_settings(): void
    {
        Setting::set('dp_percent', 50);
        Setting::set('weekly_preorder_quota', 20);
        Setting::set('dp_expiry_hours', 24);
        Setting::set('remaining_expiry_days', 3);
        Setting::set('free_revisions', 1);
        Setting::set('packaging_weight_gram', 150);
        Setting::set('cancellation_policy', 'DP hangus setelah produksi berjalan.');

        $this->get('/faq-kebijakan')->assertOk()
            ->assertSee('FAQ & Kebijakan Toko')
            ->assertSee('DP 50%')
            ->assertSee('Sisa 50%')
            ->assertSee('20 pesanan pre-order per minggu')
            ->assertSee('24 jam')
            ->assertSee('3 hari')
            ->assertSee('1x revisi gratis')
            ->assertSee('150 gram')
            ->assertSee('DP hangus setelah produksi berjalan.');

        Setting::set('dp_percent', 40);

        $this->get('/faq-kebijakan')->assertOk()
            ->assertSee('DP 40%')
            ->assertSee('Sisa 60%')
            ->assertDontSee('DP 50%');
    }

    public function test_galeri_menampilkan_foto_karya_dan_empty_state(): void
    {
        $this->get('/galeri')->assertOk()
            ->assertSee('Galeri karya rajutan akan segera kami unggah.');

        $product = Product::factory()->create([
            'name' => 'Tas Bahu Rajut',
            'slug' => 'tas-bahu-rajut',
            'is_active' => true,
        ]);

        GalleryItem::create([
            'title' => 'Custom Shoulder Bag — Kak Tania',
            'path' => 'gallery/tania.webp',
            'product_id' => $product->id,
            'sort' => 1,
        ]);

        $this->get('/galeri')->assertOk()
            ->assertSee('Custom Shoulder Bag — Kak Tania')
            ->assertSee(route('product.show', $product->slug));
    }

    public function test_tentang_kami_tampil_dengan_cerita_brand(): void
    {
        Setting::set('admin_whatsapp', '6281234567890');

        $this->get('/tentang')->assertOk()
            ->assertSee('Handmade, Unique, Made for You.')
            ->assertSee('Tentang Loopie Carry')
            ->assertSee('https://wa.me/6281234567890?text=', false);
    }

    public function test_komponen_wa_button_membuat_link_dengan_pesan_otomatis(): void
    {
        Setting::set('admin_whatsapp', '62 812-3456-7890');

        $html = Blade::render('<x-wa-button product="Sarung Tumbler" :options="[\'Pink\', \'750ml\', \'Tali Panjang\']" />');

        $expected = 'https://wa.me/6281234567890?text='.rawurlencode('Halo Loopie Carry, saya mau tanya Sarung Tumbler (Pink · 750ml · Tali Panjang).');

        $this->assertStringContainsString($expected, $html);
        $this->assertStringContainsString('Tanya via WA', $html);
    }

    public function test_wa_button_terpasang_di_footer_dan_detail_produk_mengikuti_opsi(): void
    {
        Setting::set('admin_whatsapp', '6281299998888');

        $this->get('/')->assertOk()
            ->assertSee('https://wa.me/6281299998888?text='.rawurlencode('Halo Loopie Carry, saya mau tanya tentang produk rajutan.'), false)
            ->assertSee('https://instagram.com/loopiecarry')
            ->assertSee('https://www.tiktok.com/@loopiecarry')
            ->assertSee(route('faq'))
            ->assertSee(route('gallery'))
            ->assertSee(route('about'));

        $product = Product::factory()->create(['name' => 'Sarung Tumbler', 'slug' => 'sarung-tumbler']);
        $warna = $product->options()->create(['name' => 'Warna', 'sort' => 1]);
        $pink = $warna->values()->create(['value' => 'Pink', 'extra_price' => 0, 'sort' => 1]);
        $ukuran = $product->options()->create(['name' => 'Ukuran', 'sort' => 2]);
        $ml750 = $ukuran->values()->create(['value' => '750ml', 'extra_price' => 5000, 'sort' => 1]);

        Livewire::test(ProductOptionPicker::class, ['product' => $product])
            ->call('selectOption', $warna->id, $pink->id)
            ->call('selectOption', $ukuran->id, $ml750->id)
            ->assertSee('https://wa.me/6281299998888?text='.rawurlencode('Halo Loopie Carry, saya mau tanya Sarung Tumbler (Pink · 750ml).'), false);
    }
}
