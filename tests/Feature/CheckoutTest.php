<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentKind;
use App\Enums\PaymentStatus;
use App\Enums\ProductType;
use App\Livewire\Shop\Checkout;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (empty(config('app.key'))) {
            config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
        }

        config([
            'rajaongkir.api_key' => 'test-api-key',
            'rajaongkir.base_url' => 'https://rajaongkir.komerce.id/api/v1',
            'rajaongkir.couriers' => 'jne:jnt:sicepat:pos',
            'rajaongkir.fake' => false,
        ]);

        Setting::set('dp_percent', 50);
        Setting::set('weekly_preorder_quota', 20);
        Setting::set('dp_expiry_hours', 24);
        Setting::set('packaging_weight_gram', 150);
        Setting::set('origin_destination_id', '55281');
        Setting::set('bank_accounts', [
            ['bank' => 'BCA', 'number' => '1234567890', 'name' => 'Loopie Carry'],
        ]);

        $this->fakeRajaOngkir();
    }

    private function fakeRajaOngkir(): void
    {
        Http::fake([
            'https://rajaongkir.komerce.id/api/v1/destination/domestic-destination*' => Http::response([
                'meta' => ['code' => 200, 'status' => 'success'],
                'data' => [
                    [
                        'id' => 31711,
                        'label' => 'GAMBIR, JAKARTA PUSAT, DKI JAKARTA, 10110',
                        'subdistrict_name' => 'Gambir',
                        'district_name' => 'Gambir',
                        'city_name' => 'Jakarta Pusat',
                        'province_name' => 'DKI Jakarta',
                        'zip_code' => '10110',
                    ],
                ],
            ]),
            'https://rajaongkir.komerce.id/api/v1/calculate/domestic-cost' => Http::response([
                'meta' => ['code' => 200, 'status' => 'success'],
                'data' => [
                    [
                        'code' => 'sicepat',
                        'name' => 'SiCepat Express',
                        'service' => 'REG',
                        'description' => 'Reguler',
                        'cost' => 16000,
                        'etd' => '2-3 hari',
                    ],
                    [
                        'code' => 'jne',
                        'name' => 'JNE',
                        'service' => 'REG',
                        'description' => 'Layanan Reguler',
                        'cost' => 18000,
                        'etd' => '2-3 hari',
                    ],
                ],
            ]),
        ]);
    }

    public function test_checkout_preorder_membuat_order_menunggu_dp_dan_halaman_sukses(): void
    {
        $product = Product::factory()->create([
            'name' => 'Sarung Tumbler Rajut',
            'base_price' => 55000,
            'type' => ProductType::Preorder,
            'weight_gram' => 200,
        ]);
        $warna = $product->options()->create(['name' => 'Warna', 'sort' => 1]);
        $pink = $warna->values()->create(['value' => 'Pink', 'extra_price' => 0, 'sort' => 1]);
        $tali = $product->options()->create(['name' => 'Tali', 'sort' => 2]);
        $panjang = $tali->values()->create(['value' => 'Panjang', 'extra_price' => 5000, 'sort' => 1]);

        app(CartService::class)->add($product, [$warna->id => $pink->id, $tali->id => $panjang->id], 2);

        $component = Livewire::test(Checkout::class)
            ->set('guestName', 'Nadia Putri')
            ->set('guestPhone', '081298765432')
            ->set('guestEmail', 'nadia@example.test')
            ->set('destinationSearch', 'gambir')
            ->call('selectDestination', 0)
            ->set('address', 'Jl. Kaliurang KM 6,5 No. 14')
            ->call('selectShipping', 'sicepat|REG')
            ->call('placeOrder')
            ->assertHasErrors(['agreedPolicy'])
            ->set('agreedPolicy', true)
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::with(['items', 'payments'])->firstOrFail();

        $this->assertMatchesRegularExpression('/^LC-\d{6}-[A-Z0-9]{4}$/', $order->code);
        $this->assertSame(ProductType::Preorder, $order->type);
        $this->assertSame(OrderStatus::MenungguDp, $order->status);
        $this->assertSame(120000, $order->subtotal);
        $this->assertSame(16000, $order->shipping_cost);
        $this->assertSame(136000, $order->total);
        $this->assertSame(60000, $order->dp_amount);
        $this->assertSame(76000, $order->remaining_amount);
        $this->assertSame('sicepat', $order->courier);
        $this->assertSame('REG', $order->courier_service);
        $this->assertSame(550, $order->actual_weight_gram);

        $this->assertCount(1, $order->items);
        $this->assertSame('Pink', $order->items[0]->selected_options[0]['value']);
        $this->assertSame(2, $order->items[0]->qty);

        $this->assertCount(1, $order->payments);
        $payment = $order->payments[0];
        $this->assertSame(PaymentKind::Dp, $payment->kind);
        $this->assertSame(60000, $payment->amount);
        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertNotNull($payment->expires_at);

        $this->assertSame(0, app(CartService::class)->totalQty());

        $component->assertRedirectContains('/checkout/sukses/'.$order->code);

        // Tanpa signature ditolak (403); dengan signature tampil lengkap.
        $this->get('/checkout/sukses/'.$order->code)->assertForbidden();

        $signedUrl = URL::signedRoute('checkout.success', ['order' => $order->code]);
        $this->get($signedUrl)
            ->assertOk()
            ->assertSee($order->code)
            ->assertSee('Rp60.000')
            ->assertSee('1234567890');
    }

    public function test_checkout_ready_stock_membuat_order_lunas_penuh_dan_mengurangi_stok(): void
    {
        $ready = Product::factory()->create([
            'name' => 'Ganci Bunga',
            'base_price' => 25001,
            'type' => ProductType::Ready,
            'stock' => 5,
            'weight_gram' => 50,
        ]);

        app(CartService::class)->add($ready, [], 2);

        Livewire::test(Checkout::class)
            ->set('guestName', 'Alya Rahma')
            ->set('guestPhone', '081234567890')
            ->set('destinationSearch', 'gambir')
            ->call('selectDestination', 0)
            ->set('address', 'Jl. Sudirman No. 10 Jakarta')
            ->call('selectShipping', 'jne|REG')
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::with('payments')->firstOrFail();

        $this->assertSame(ProductType::Ready, $order->type);
        $this->assertSame(OrderStatus::MenungguPembayaran, $order->status);
        $this->assertSame(50002, $order->subtotal);
        $this->assertSame(18000, $order->shipping_cost);
        $this->assertSame(68002, $order->total);
        $this->assertSame(0, $order->dp_amount);
        $this->assertSame(0, $order->remaining_amount);

        $this->assertSame(PaymentKind::Full, $order->payments[0]->kind);
        $this->assertSame(68002, $order->payments[0]->amount);
        $this->assertSame(3, $ready->fresh()->stock);
    }

    public function test_perhitungan_dp_selalu_dibulatkan_ke_atas_dan_tahan_manipulasi(): void
    {
        $product = Product::factory()->create([
            'base_price' => 55001,
            'type' => ProductType::Preorder,
            'weight_gram' => 200,
        ]);

        $cart = app(CartService::class);
        $key = $cart->makeKey($product->id, []);
        session()->put('cart.items', [
            $key => [
                'product_id' => $product->id,
                'selected_options' => [],
                'qty' => 1,
                'unit_price' => 100,
            ],
        ]);

        // Kurir tidak valid (manipulasi) harus ditolak.
        try {
            app(OrderService::class)->createFromCart([
                'guest_name' => 'Rina',
                'guest_phone' => '08123456789',
                'address' => 'Jl. Mawar No. 5',
                'destination_id' => '31711',
                'destination_label' => 'Gambir',
                'courier' => 'kurir_palsu',
                'courier_service' => 'GRATIS',
                'agreed_policy' => true,
            ], ProductType::Preorder);
            $this->fail('Kurir tidak valid seharusnya ditolak.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('kurir', strtolower($e->getMessage()));
        }

        // Keranjang tetap ada karena gagal.
        $this->assertSame(1, $cart->totalQty());

        $order = app(OrderService::class)->createFromCart([
            'guest_name' => 'Rina',
            'guest_phone' => '08123456789',
            'address' => 'Jl. Mawar No. 5',
            'destination_id' => '31711',
            'destination_label' => 'Gambir',
            'courier' => 'sicepat',
            'courier_service' => 'REG',
            'agreed_policy' => true,
        ], ProductType::Preorder);

        $this->assertSame(55001, $order->subtotal);
        $this->assertSame(27501, $order->dp_amount);
        $this->assertSame(43500, $order->remaining_amount); // (55001 - 27501) + 16000
    }

    public function test_kuota_preorder_penuh_menolak_checkout_dan_menjaga_keranjang(): void
    {
        Setting::set('weekly_preorder_quota', 1);

        $product = Product::factory()->create([
            'base_price' => 70000,
            'type' => ProductType::Preorder,
        ]);

        // Pesanan dibatalkan/kedaluwarsa tidak mengurangi kuota; pesanan aktif memenuhi kuota.
        Order::factory()->create([
            'type' => ProductType::Preorder,
            'status' => OrderStatus::Dibatalkan,
            'created_at' => now(),
        ]);
        Order::factory()->create([
            'type' => ProductType::Preorder,
            'status' => OrderStatus::DpDibayar,
            'created_at' => now(),
        ]);

        app(CartService::class)->add($product, [], 1);

        Livewire::test(Checkout::class)
            ->set('guestName', 'Siska')
            ->set('guestPhone', '081234567890')
            ->set('destinationSearch', 'gambir')
            ->call('selectDestination', 0)
            ->set('address', 'Jl. Melati No. 8 Sleman')
            ->set('agreedPolicy', true)
            ->call('placeOrder')
            ->assertDispatched('toast', type: 'error');

        $this->assertSame(2, Order::count());
        $this->assertSame(1, app(CartService::class)->totalQty());
    }

    public function test_race_stok_menolak_checkout_kedua_dan_tidak_membuat_stok_minus(): void
    {
        $ready = Product::factory()->create([
            'name' => 'Ganci Terbatas',
            'base_price' => 20000,
            'type' => ProductType::Ready,
            'stock' => 2,
        ]);

        $cart = app(CartService::class);
        $cart->add($ready, [], 2);

        $payload = [
            'guest_name' => 'Pembeli Pertama',
            'guest_phone' => '081200000001',
            'address' => 'Jl. Anggrek No. 1',
            'destination_id' => '31711',
            'destination_label' => 'Gambir',
            'courier' => 'sicepat',
            'courier_service' => 'REG',
        ];

        $firstOrder = app(OrderService::class)->createFromCart($payload, ProductType::Ready);
        $this->assertSame(0, $ready->fresh()->stock);
        $this->assertSame(OrderStatus::MenungguPembayaran, $firstOrder->status);

        // Simulasikan sesi pembeli kedua yang sudah menaruh item ke keranjang sebelum stok habis.
        $key = $cart->makeKey($ready->id, []);
        session()->put('cart.items', [
            $key => [
                'product_id' => $ready->id,
                'selected_options' => [],
                'qty' => 2,
            ],
        ]);

        try {
            app(OrderService::class)->createFromCart(array_merge($payload, [
                'guest_name' => 'Pembeli Kedua',
            ]), ProductType::Ready);
            $this->fail('Checkout kedua seharusnya ditolak karena stok habis.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('habis', strtolower($e->getMessage()));
        }

        $this->assertSame(0, $ready->fresh()->stock);
        $this->assertSame(1, Order::count());
        $this->assertSame(2, $cart->totalQty());
    }

    public function test_keranjang_tipe_campur_mengarahkan_kembali_bila_belum_memilih_dan_hanya_menghapus_tipe_yang_dicheckout(): void
    {
        $ready = Product::factory()->create([
            'name' => 'Ganci Ready',
            'base_price' => 15000,
            'type' => ProductType::Ready,
            'stock' => 5,
        ]);
        $preorder = Product::factory()->create([
            'name' => 'Tas Preorder',
            'base_price' => 90000,
            'type' => ProductType::Preorder,
        ]);

        $cart = app(CartService::class);
        $cart->add($ready, [], 2);
        $cart->add($preorder, [], 1);

        // Tanpa memilih "Checkout yang ini dulu", /checkout mengembalikan ke /keranjang.
        $this->get(route('checkout'))->assertRedirect(route('cart'));

        // Pilih Pre-order saja.
        $cart->selectCheckoutType(ProductType::Preorder);

        Livewire::test(Checkout::class)
            ->assertSee('Tas Preorder')
            ->assertDontSee('Ganci Ready')
            ->set('guestName', 'Tari')
            ->set('guestPhone', '081234567890')
            ->set('destinationSearch', 'gambir')
            ->call('selectDestination', 0)
            ->set('address', 'Jl. Kenanga No. 3')
            ->set('agreedPolicy', true)
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::firstOrFail();
        $this->assertSame(ProductType::Preorder, $order->type);
        $this->assertSame(90000, $order->subtotal);

        // Item Preorder sudah terhapus, tetapi item Ready masih aman di keranjang!
        $summaryAfter = $cart->summary();
        $this->assertFalse($summaryAfter['has_preorder']);
        $this->assertTrue($summaryAfter['has_ready']);
        $this->assertSame(2, $summaryAfter['total_qty']);
        $this->assertSame('Ganci Ready', $summaryAfter['ready_items']->first()['product']->name);
    }

    public function test_checkout_tetap_bisa_berjalan_saat_api_ongkir_mati_dengan_fallback(): void
    {
        Http::swap(new Factory);
        Http::fake([
            'https://rajaongkir.komerce.id/api/v1/destination/domestic-destination*' => Http::response([
                'meta' => ['code' => 200, 'status' => 'success'],
                'data' => [
                    ['id' => 31711, 'label' => 'Gambir, Jakarta Pusat', 'zip_code' => '10110'],
                ],
            ]),
            'https://rajaongkir.komerce.id/api/v1/calculate/domestic-cost' => Http::response(['meta' => ['code' => 500]], 500),
        ]);

        $preorder = Product::factory()->create([
            'base_price' => 80000,
            'type' => ProductType::Preorder,
        ]);
        app(CartService::class)->add($preorder, [], 1);

        $component = Livewire::test(Checkout::class)
            ->set('guestName', 'Dina')
            ->set('guestPhone', '081234567890')
            ->set('destinationSearch', 'gambir')
            ->call('selectDestination', 0)
            ->assertSet('shippingFallback', true)
            ->assertSee('Ongkir belum bisa dihitung')
            ->set('address', 'Jl. Cendrawasih No. 12')
            ->set('agreedPolicy', true)
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::firstOrFail();
        $component->assertRedirectContains('/checkout/sukses/'.$order->code);

        $this->assertNull($order->shipping_cost);
        $this->assertNull($order->courier);
        $this->assertSame(40000, $order->dp_amount);
        $this->assertSame(40000, $order->remaining_amount);

        $signedUrl = URL::signedRoute('checkout.success', ['order' => $order->code]);
        $this->get($signedUrl)
            ->assertOk()
            ->assertSee('Ongkir akan dikonfirmasi admin');
    }
}

