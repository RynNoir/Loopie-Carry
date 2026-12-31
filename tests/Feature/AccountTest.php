<?php

namespace Tests\Feature;

use App\Enums\CustomRequestStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentKind;
use App\Enums\PaymentStatus;
use App\Enums\ProductType;
use App\Livewire\Shop\Account\AddressBook;
use App\Livewire\Shop\Account\Profile;
use App\Livewire\Shop\Checkout;
use App\Models\Address;
use App\Models\Category;
use App\Models\CustomRequest;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\AddressService;
use App\Services\CartService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class AccountTest extends TestCase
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
        Setting::set('packaging_weight_gram', 150);
        Setting::set('origin_destination_id', '55281');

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
                ],
            ]),
        ]);
    }

    public function test_halaman_akun_wajib_login_dan_pelanggan_bisa_ubah_profil_serta_sandi(): void
    {
        $this->get(route('account'))->assertRedirect(route('login'));
        $this->get(route('account.addresses'))->assertRedirect(route('login'));
        $this->get(route('account.orders'))->assertRedirect(route('login'));
        $this->get(route('account.custom-requests'))->assertRedirect(route('login'));

        $customer = User::factory()->create([
            'name' => 'Siti Lama',
            'email' => 'siti@example.test',
            'phone' => '081200000011',
            'password' => Hash::make('rahasia123'),
        ]);

        $this->actingAs($customer)
            ->get(route('account'))
            ->assertOk()
            ->assertSee('Halo, Siti Lama!')
            ->assertSee('Data Profil');

        Livewire::actingAs($customer)
            ->test(Profile::class)
            ->set('name', 'Siti Baru')
            ->set('phone', '081299998888')
            ->call('saveProfile')
            ->assertHasNoErrors()
            ->set('currentPassword', 'rahasia123')
            ->set('newPassword', 'sandibaru123')
            ->set('newPasswordConfirmation', 'sandibaru123')
            ->call('updatePassword')
            ->assertHasNoErrors();

        $customer->refresh();
        $this->assertSame('Siti Baru', $customer->name);
        $this->assertSame('081299998888', $customer->phone);
        $this->assertTrue(Hash::check('sandibaru123', $customer->password));
    }

    public function test_buku_alamat_autocomplete_crud_dan_isolasi_antar_pelanggan(): void
    {
        $userA = User::factory()->create(['name' => 'User A', 'phone' => '081211111111']);
        $userB = User::factory()->create(['name' => 'User B', 'phone' => '081222222222']);

        Livewire::actingAs($userA)
            ->test(AddressBook::class)
            ->call('startCreate')
            ->set('recipient', 'Nadia Rumah')
            ->set('phone', '081234567890')
            ->set('destinationSearch', 'gambir')
            ->call('selectDestination', 0)
            ->set('address', 'Jl. Merdeka Barat No. 10')
            ->call('save')
            ->assertHasNoErrors()
            ->call('startCreate')
            ->set('recipient', 'Nadia Kantor')
            ->set('phone', '081234567899')
            ->set('destinationSearch', 'gambir')
            ->call('selectDestination', 0)
            ->set('address', 'Jl. Thamrin No. 5')
            ->set('isDefault', true)
            ->call('save')
            ->assertHasNoErrors();

        $addresses = Address::where('user_id', $userA->id)->orderBy('id')->get();
        $this->assertCount(2, $addresses);
        $this->assertFalse($addresses[0]->is_default);
        $this->assertTrue($addresses[1]->is_default);

        // User B tidak boleh mengubah atau menghapus alamat User A.
        try {
            app(AddressService::class)->deleteForUser($userB, $addresses[0]->id);
            $this->fail('User B seharusnya tidak bisa menghapus alamat User A.');
        } catch (ModelNotFoundException) {
            $this->assertDatabaseHas('addresses', ['id' => $addresses[0]->id]);
        }

        Livewire::actingAs($userA)
            ->test(AddressBook::class)
            ->call('setDefault', $addresses[0]->id)
            ->call('delete', $addresses[1]->id);

        $this->assertCount(1, $userA->addresses()->get());
        $this->assertTrue($addresses[0]->fresh()->is_default);
    }

    public function test_keranjang_session_tamu_digabung_ke_akun_saat_login(): void
    {
        $user = User::factory()->create([
            'email' => 'pembeli@example.test',
            'password' => Hash::make('password123'),
        ]);

        $ready = Product::factory()->create([
            'name' => 'Ganci Bunga',
            'base_price' => 20000,
            'type' => ProductType::Ready,
            'stock' => 4,
        ]);
        $preorder = Product::factory()->create([
            'name' => 'Kupluk Rajut',
            'base_price' => 75000,
            'type' => ProductType::Preorder,
        ]);

        // Simpan 2 qty Ganci Bunga di akun user sebelumnya.
        $this->actingAs($user);
        $cart = app(CartService::class);
        $cart->add($ready, [], 2);
        $this->assertSame(2, $cart->totalQty());

        // Logout agar kembali jadi tamu (session kosong).
        $this->post(route('logout'));
        $this->assertGuest();

        // Sebagai tamu, masukkan 3 qty Ganci Bunga (total melebihi stok 4 -> harus ter-clamp ke 4) + 1 Kupluk Rajut.
        $cart->add($ready, [], 3);
        $cart->add($preorder, [], 1);

        $this->post(route('login'), [
            'email' => 'pembeli@example.test',
            'password' => 'password123',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);

        $summary = app(CartService::class)->summary();
        $this->assertSame(5, $summary['total_qty']); // 4 Ganci (clamped ke stok) + 1 Kupluk
        $this->assertSame(4, $summary['ready_items']->first()['qty']);
        $this->assertSame(1, $summary['preorder_items']->first()['qty']);
    }

    public function test_checkout_memakai_alamat_tersimpan_dan_bisa_menyimpan_alamat_baru(): void
    {
        $user = User::factory()->create(['name' => 'Tari', 'phone' => '081200000055']);

        app(AddressService::class)->saveForUser($user, [
            'recipient' => 'Tari Rumah',
            'phone' => '081277776666',
            'address' => 'Jl. Kaliurang KM 6,5 No. 14',
            'destination_id' => '31711',
            'destination_label' => 'GAMBIR, JAKARTA PUSAT, DKI JAKARTA, 10110',
            'postal_code' => '10110',
            'is_default' => true,
        ]);

        $ready = Product::factory()->create([
            'name' => 'Ganci Ready',
            'base_price' => 25000,
            'type' => ProductType::Ready,
            'stock' => 5,
        ]);

        $this->actingAs($user);
        app(CartService::class)->add($ready, [], 1);

        // Alamat utama otomatis terisi dan ongkir langsung terhitung saat membuka Checkout.
        Livewire::test(Checkout::class)
            ->assertSet('guestName', 'Tari Rumah')
            ->assertSet('destinationId', '31711')
            ->assertSet('shippingFallback', false)
            ->assertSee('SICEPAT REG')
            ->call('useNewAddress')
            ->set('guestName', 'Tari Alamat Baru')
            ->set('guestPhone', '081288889999')
            ->set('destinationSearch', 'gambir')
            ->call('selectDestination', 0)
            ->set('address', 'Jl. Sudirman Kav. 25 Jakarta')
            ->set('saveNewAddress', true)
            ->call('placeOrder')
            ->assertHasNoErrors();

        $this->assertCount(2, $user->addresses()->get());
        $order = Order::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('Tari Alamat Baru', $order->guest_name);
        $this->assertSame(41000, $order->total);
    }

    public function test_pesanan_saya_dan_request_custom_saya_terisolasi_serta_bisa_bayar_pelunasan(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $category = Category::factory()->create(['name' => 'Tas', 'slug' => 'tas']);

        $orderA = Order::factory()->create([
            'user_id' => $userA->id,
            'code' => 'LC-261231-0001',
            'type' => ProductType::Preorder,
            'status' => OrderStatus::MenungguPelunasan,
            'subtotal' => 100000,
            'shipping_cost' => 16000,
            'total' => 116000,
            'dp_amount' => 50000,
            'remaining_amount' => 66000,
            'result_photo_path' => 'orders/results/hasil.webp',
        ]);
        $orderA->items()->create([
            'product_name' => 'Tas Rajut User A',
            'selected_options' => [],
            'qty' => 1,
            'unit_price' => 100000,
            'line_total' => 100000,
        ]);
        $orderA->payments()->create([
            'kind' => PaymentKind::Remaining,
            'amount' => 66000,
            'method' => 'manual',
            'status' => PaymentStatus::Pending,
            'expires_at' => now()->addDays(2),
        ]);

        $orderB = Order::factory()->create([
            'user_id' => $userB->id,
            'code' => 'LC-261231-0002',
        ]);

        $customA = CustomRequest::create([
            'user_id' => $userA->id,
            'guest_name' => $userA->name,
            'phone' => '081200000010',
            'category_id' => $category->id,
            'description' => 'Tas rajut custom khusus milik User A.',
            'status' => CustomRequestStatus::PenawaranDikirim,
            'offered_price' => 180000,
            'offered_weight_gram' => 450,
        ]);
        CustomRequest::create([
            'user_id' => $userB->id,
            'guest_name' => $userB->name,
            'phone' => '081200000020',
            'category_id' => $category->id,
            'description' => 'Karpet milik User B.',
            'status' => CustomRequestStatus::Diajukan,
        ]);

        $this->actingAs($userA)
            ->get(route('account.orders'))
            ->assertOk()
            ->assertSee($orderA->code)
            ->assertSee('Tas Rajut User A')
            ->assertSee('Bayar Pelunasan')
            ->assertSee(route('payment.show', $orderA->code))
            ->assertDontSee($orderB->code);

        $this->actingAs($userA)
            ->get(route('account.orders.show', $orderA->code))
            ->assertOk()
            ->assertSee('Timeline Status')
            ->assertSee('Bayar Pelunasan')
            ->assertSee(route('payment.show', $orderA->code));

        // User B tidak boleh membuka detail pesanan User A.
        $this->actingAs($userB)
            ->get(route('account.orders.show', $orderA->code))
            ->assertForbidden();

        // Request Custom Saya hanya menampilkan milik User A.
        $this->actingAs($userA)
            ->get(route('account.custom-requests'))
            ->assertOk()
            ->assertSee("#REQ-{$customA->id}")
            ->assertSee('Rp180.000')
            ->assertSee('Setujui & Bayar DP', false)
            ->assertDontSee('Karpet milik User B.');
    }
}
