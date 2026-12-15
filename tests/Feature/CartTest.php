<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Livewire\Shop\Cart;
use App\Livewire\Shop\ProductOptionPicker;
use App\Models\Product;
use App\Models\Setting;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (empty(config('app.key'))) {
            config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
        }

        Setting::set('dp_percent', 50);
    }

    public function test_keranjang_kosong_menampilkan_empty_state_dan_rute_aktif(): void
    {
        $this->get(route('cart'))
            ->assertOk()
            ->assertSee('Keranjangmu masih kosong.')
            ->assertSee('Lihat Katalog')
            ->assertSee(route('catalog'));
    }

    public function test_tambah_dari_product_option_picker_masuk_keranjang_dan_badge_header_tampil(): void
    {
        $product = Product::factory()->create([
            'name' => 'Sarung Tumbler Pink',
            'slug' => 'sarung-tumbler-pink',
            'base_price' => 55000,
            'type' => ProductType::Preorder,
        ]);

        $warna = $product->options()->create(['name' => 'Warna', 'sort' => 1]);
        $pink = $warna->values()->create(['value' => 'Pink', 'color_hex' => '#E8B4B8', 'extra_price' => 0, 'sort' => 1]);

        $ukuran = $product->options()->create(['name' => 'Ukuran', 'sort' => 2]);
        $besar = $ukuran->values()->create(['value' => '750ml', 'extra_price' => 5000, 'sort' => 1]);

        Livewire::test(ProductOptionPicker::class, ['product' => $product])
            ->call('selectOption', $warna->id, $pink->id)
            ->call('selectOption', $ukuran->id, $besar->id)
            ->call('addToCart')
            ->assertDispatched('cart-item-validated')
            ->assertDispatched('cart-updated', count: 1)
            ->assertDispatched('toast', message: 'Yay, masuk keranjang!');

        $this->assertSame(1, app(CartService::class)->totalQty());

        $this->get(route('cart'))
            ->assertOk()
            ->assertSee('Sarung Tumbler Pink')
            ->assertSee('Pink · 750ml')
            ->assertSee('Rp60.000')
            ->assertSee('Item pre-order dibayar DP 50% dulu.')
            ->assertSee('Bayar sekarang (DP 50%)')
            ->assertSee('Rp30.000');
    }

    public function test_kombinasi_produk_dan_opsi_unik_serta_urutan_key_konsisten(): void
    {
        $product = Product::factory()->create([
            'base_price' => 40000,
            'type' => ProductType::Preorder,
        ]);

        $optA = $product->options()->create(['name' => 'Warna', 'sort' => 1]);
        $pink = $optA->values()->create(['value' => 'Pink', 'extra_price' => 0, 'sort' => 1]);
        $sage = $optA->values()->create(['value' => 'Sage', 'extra_price' => 2000, 'sort' => 2]);

        $optB = $product->options()->create(['name' => 'Tali', 'sort' => 2]);
        $pendek = $optB->values()->create(['value' => 'Pendek', 'extra_price' => 0, 'sort' => 1]);

        $cart = app(CartService::class);
        $cart->add($product, [$optA->id => $pink->id, $optB->id => $pendek->id], 1);
        $cart->add($product, [$optB->id => $pendek->id, $optA->id => $pink->id], 2);
        $cart->add($product, [$optA->id => $sage->id, $optB->id => $pendek->id], 1);

        $summary = $cart->summary();

        $this->assertSame(2, $summary['unique_count']);
        $this->assertSame(4, $summary['total_qty']);
        $this->assertSame(162000, $summary['subtotal']);
    }

    public function test_ubah_qty_hapus_dan_validasi_stok_ready_stock(): void
    {
        $ready = Product::factory()->create([
            'name' => 'Ganci Bunga',
            'base_price' => 15000,
            'type' => ProductType::Ready,
            'stock' => 2,
        ]);

        $cart = app(CartService::class);
        $cart->add($ready, [], 1);
        $key = $cart->summary()['items']->first()['key'];

        Livewire::test(Cart::class)
            ->call('increment', $key)
            ->assertDispatched('cart-updated', count: 2)
            ->call('increment', $key)
            ->assertDispatched('toast', message: 'Stok Ganci Bunga hanya tersedia 2 pcs.', type: 'error')
            ->assertSee('Rp30.000');

        $this->assertSame(2, app(CartService::class)->totalQty());

        Livewire::test(Cart::class)
            ->call('decrement', $key)
            ->assertDispatched('cart-updated', count: 1)
            ->call('remove', $key)
            ->assertDispatched('cart-updated', count: 0)
            ->assertSee('Keranjangmu masih kosong.');
    }

    public function test_harga_selalu_dihitung_ulang_di_server_tidak_terpengaruh_manipulasi(): void
    {
        $product = Product::factory()->create([
            'name' => 'Tas Rajut',
            'base_price' => 100000,
            'type' => ProductType::Preorder,
        ]);
        $opsi = $product->options()->create(['name' => 'Ukuran', 'sort' => 1]);
        $medium = $opsi->values()->create(['value' => 'Medium', 'extra_price' => 15000, 'sort' => 1]);

        $cart = app(CartService::class);
        $key = $cart->makeKey($product->id, [$opsi->id => $medium->id]);

        // Simulasikan session yang disisipi field harga palsu (Rp1.000).
        session()->put('cart.items', [
            $key => [
                'product_id' => $product->id,
                'selected_options' => [$opsi->id => $medium->id],
                'qty' => 2,
                'unit_price' => 1000,
                'line_total' => 2000,
            ],
        ]);

        // Harga di server tetap mengikuti PricingService (100000 + 15000 = 115000 per item).
        $summary = $cart->summary();
        $this->assertSame(115000, $summary['items']->first()['unit_price']);
        $this->assertSame(230000, $summary['subtotal']);
        $this->assertSame(115000, $summary['dp_amount']);

        // Ubah base_price di database -> ringkasan langsung mengikuti harga terbaru di server.
        $product->update(['base_price' => 120000]);
        $updated = $cart->summary();
        $this->assertSame(270000, $updated['subtotal']);
        $this->assertSame(135000, $updated['dp_amount']);
    }

    public function test_ready_dan_preorder_tidak_bisa_dicampur_dan_punya_tombol_checkout_yang_ini_dulu(): void
    {
        $ready = Product::factory()->create([
            'name' => 'Ganci Ready',
            'base_price' => 15000,
            'type' => ProductType::Ready,
            'stock' => 5,
        ]);
        $preorder = Product::factory()->create([
            'name' => 'Kupluk Rajut',
            'base_price' => 80000,
            'type' => ProductType::Preorder,
        ]);

        $cart = app(CartService::class);
        $cart->add($ready, [], 2);
        $cart->add($preorder, [], 1);

        $this->get(route('cart'))
            ->assertOk()
            ->assertSee('Produk Ready Stock dan Pre-order tidak bisa digabung dalam satu checkout')
            ->assertSee('Checkout yang ini dulu')
            ->assertSee('Ganci Ready')
            ->assertSee('Kupluk Rajut');

        Livewire::test(Cart::class)
            ->call('checkout', null)
            ->assertDispatched('toast', message: 'Produk Ready Stock dan Pre-order tidak bisa digabung dalam satu checkout.', type: 'error')
            ->call('checkout', 'preorder')
            ->assertDispatched('toast', message: 'Siap checkout Pre-order! Halaman checkout akan hadir di tahap berikutnya.');

        $this->assertSame(ProductType::Preorder, $cart->selectedCheckoutType());
        $this->assertCount(1, $cart->itemsForCheckout());
        $this->assertSame('Kupluk Rajut', $cart->itemsForCheckout()->first()['product']->name);
    }

    public function test_produk_custom_dan_nonaktif_ditolak_masuk_keranjang(): void
    {
        $custom = Product::factory()->create(['type' => ProductType::Custom]);
        $inactive = Product::factory()->create(['is_active' => false]);

        $cart = app(CartService::class);

        try {
            $cart->add($custom);
            $this->fail('Produk custom seharusnya ditolak.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Request Custom', $e->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        $cart->add($inactive);
    }
}
