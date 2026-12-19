<?php

namespace Tests\Feature;

use App\Enums\CustomRequestStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentKind;
use App\Enums\PaymentStatus;
use App\Enums\ProductType;
use App\Livewire\Admin\CustomRequestDetail;
use App\Livewire\Admin\CustomRequestsIndex;
use App\Livewire\Shop\CustomRequestForm;
use App\Livewire\Shop\CustomRequestOffer;
use App\Models\Category;
use App\Models\CustomRequest;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class CustomRequestTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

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
        Setting::set('admin_whatsapp', '6281200000000');

        $this->category = Category::factory()->create([
            'name' => 'Tas',
            'slug' => 'tas',
        ]);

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

    public function test_tamu_bisa_mengajukan_request_custom_dengan_maksimal_3_foto(): void
    {
        $this->get(route('custom'))
            ->assertOk()
            ->assertSee('Wujudkan Rajutan Impianmu')
            ->assertSee('Admin akan mengirimkan penawaran harga dalam 1x24 jam.');

        $photos = [
            UploadedFile::fake()->image('ref1.jpg', 400, 400),
            UploadedFile::fake()->image('ref2.png', 400, 400),
            UploadedFile::fake()->image('ref3.jpg', 400, 400),
        ];

        Livewire::test(CustomRequestForm::class)
            ->set('categoryId', (string) $this->category->id)
            ->set('guestName', 'Tania Wijaya')
            ->set('phone', '081234567890')
            ->set('description', 'Tas bahu motif bunga warna burgundy dan cream dengan tali kepang.')
            ->call('selectColorPreset', 'Burgundy')
            ->set('sizeNote', '25 x 20 cm')
            ->set('neededBy', now()->addDays(14)->format('Y-m-d'))
            ->set('photos', $photos)
            ->set('agreedPolicy', true)
            ->call('submit')
            ->assertHasNoErrors();

        $customRequest = CustomRequest::with('images')->firstOrFail();

        $this->assertSame(CustomRequestStatus::Diajukan, $customRequest->status);
        $this->assertSame('Tania Wijaya', $customRequest->guest_name);
        $this->assertSame('Burgundy', $customRequest->colors);
        $this->assertCount(3, $customRequest->images);

        foreach ($customRequest->images as $image) {
            Storage::disk('public')->assertExists($image->path);
        }

        // Mengirim lebih dari 3 foto harus ditolak validasi.
        Livewire::test(CustomRequestForm::class)
            ->set('categoryId', (string) $this->category->id)
            ->set('guestName', 'Salsa')
            ->set('phone', '081234567891')
            ->set('description', 'Tas rajut custom ukuran besar dengan empat foto referensi.')
            ->set('photos', [
                UploadedFile::fake()->image('1.jpg'),
                UploadedFile::fake()->image('2.jpg'),
                UploadedFile::fake()->image('3.jpg'),
                UploadedFile::fake()->image('4.jpg'),
            ])
            ->set('agreedPolicy', true)
            ->call('submit')
            ->assertHasErrors(['photos']);
    }

    public function test_halaman_admin_request_custom_dilindungi_role_dan_menampilkan_daftar(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $req = CustomRequest::create([
            'guest_name' => 'Wulan Ningsih',
            'phone' => '081300000001',
            'category_id' => $this->category->id,
            'description' => 'Dompet rajut motif daisy.',
            'status' => CustomRequestStatus::Diajukan,
        ]);

        $this->actingAs($customer)->get(route('admin.custom-requests.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.custom-requests.index'))
            ->assertOk()
            ->assertSee("#REQ-{$req->id}")
            ->assertSee('Wulan Ningsih');

        Livewire::actingAs($admin)
            ->test(CustomRequestsIndex::class)
            ->set('status', CustomRequestStatus::Diajukan->value)
            ->assertSee('Wulan Ningsih')
            ->set('status', CustomRequestStatus::Ditolak->value)
            ->assertDontSee('Wulan Ningsih');
    }

    public function test_alur_lengkap_request_custom_sampai_penawaran_disetujui_menjadi_order_menunggu_dp(): void
    {
        $admin = User::factory()->admin()->create();

        $req = CustomRequest::create([
            'guest_name' => 'Siska Amalia',
            'phone' => '081298765432',
            'category_id' => $this->category->id,
            'description' => 'Tas selempang rajut motif strawberry dengan furing.',
            'colors' => 'Blush Pink',
            'size_note' => '22 x 18 cm',
            'status' => CustomRequestStatus::Diajukan,
        ]);

        // Admin meninjau dan mengirim penawaran.
        Livewire::actingAs($admin)
            ->test(CustomRequestDetail::class, ['customRequest' => $req])
            ->call('markInReview')
            ->assertSet('customRequest.status', CustomRequestStatus::Ditinjau)
            ->set('offeredPrice', '180000')
            ->set('offeredWeightGram', '450')
            ->set('adminNote', 'Estimasi pengerjaan 10 hari kerja.')
            ->call('sendOffer')
            ->assertHasNoErrors()
            ->assertSee('Kirim Penawaran via WA')
            ->assertSee('Rp180.000');

        $req->refresh();
        $this->assertSame(CustomRequestStatus::PenawaranDikirim, $req->status);
        $this->assertSame(180000, $req->offered_price);
        $this->assertSame(450, $req->offered_weight_gram);

        // Link tanpa signature harus ditolak (403).
        $this->get('/custom/penawaran/'.$req->id)->assertForbidden();

        // Pembeli membuka signed URL, melihat penawaran, lalu menyetujui & checkout custom.
        $signedUrl = URL::signedRoute('custom.offer', ['customRequest' => $req->id]);
        $this->get($signedUrl)
            ->assertOk()
            ->assertSee("#REQ-{$req->id}")
            ->assertSee('Rp180.000')
            ->assertSee('Setujui & Bayar DP', false);

        $component = Livewire::test(CustomRequestOffer::class, ['customRequest' => $req])
            ->call('startCheckout')
            ->set('destinationSearch', 'gambir')
            ->call('selectDestination', 0)
            ->set('address', 'Jl. Kaliurang KM 7 No. 22')
            ->call('selectShipping', 'sicepat|REG')
            ->set('agreedPolicy', true)
            ->call('approveAndCheckout')
            ->assertHasNoErrors();

        $req->refresh();
        $order = Order::with(['items', 'payments'])->findOrFail($req->order_id);

        $this->assertSame(CustomRequestStatus::Disetujui, $req->status);
        $this->assertSame(ProductType::Custom, $order->type);
        $this->assertSame(OrderStatus::MenungguDp, $order->status);
        $this->assertSame(180000, $order->subtotal);
        $this->assertSame(16000, $order->shipping_cost);
        $this->assertSame(196000, $order->total);
        $this->assertSame(90000, $order->dp_amount);
        $this->assertSame(106000, $order->remaining_amount);
        $this->assertSame(600, $order->actual_weight_gram); // 450g + 150g kemasan
        $this->assertCount(1, $order->items);
        $this->assertNull($order->items[0]->product_id);
        $this->assertSame(PaymentKind::Dp, $order->payments[0]->kind);
        $this->assertSame(90000, $order->payments[0]->amount);
        $this->assertSame(PaymentStatus::Pending, $order->payments[0]->status);

        $component->assertRedirectContains('/checkout/sukses/'.$order->code);

        // Persetujuan kedua pada request yang sama harus ditolak tanpa membuat order ganda.
        Livewire::test(CustomRequestOffer::class, ['customRequest' => $req])
            ->set('destinationSearch', 'gambir')
            ->call('selectDestination', 0)
            ->set('address', 'Jl. Kaliurang KM 7 No. 22')
            ->set('agreedPolicy', true)
            ->call('approveAndCheckout')
            ->assertDispatched('toast', type: 'error');

        $this->assertSame(1, Order::count());
    }

    public function test_kuota_penuh_menolak_persetujuan_custom_tanpa_mengubah_status(): void
    {
        Setting::set('weekly_preorder_quota', 1);

        Order::factory()->create([
            'type' => ProductType::Preorder,
            'status' => OrderStatus::DpDibayar,
            'created_at' => now(),
        ]);

        $req = CustomRequest::create([
            'guest_name' => 'Rina',
            'phone' => '081200000099',
            'category_id' => $this->category->id,
            'description' => 'Karpet bunga custom.',
            'status' => CustomRequestStatus::PenawaranDikirim,
            'offered_price' => 250000,
            'offered_weight_gram' => 800,
        ]);

        Livewire::test(CustomRequestOffer::class, ['customRequest' => $req])
            ->call('startCheckout')
            ->set('destinationSearch', 'gambir')
            ->call('selectDestination', 0)
            ->set('address', 'Jl. Sudirman No. 12')
            ->set('agreedPolicy', true)
            ->call('approveAndCheckout')
            ->assertDispatched('toast', type: 'error');

        $req->refresh();
        $this->assertSame(CustomRequestStatus::PenawaranDikirim, $req->status);
        $this->assertNull($req->order_id);
        $this->assertSame(1, Order::count());
    }

    public function test_admin_menolak_request_dan_pembeli_bisa_membatalkan_penawaran(): void
    {
        $admin = User::factory()->admin()->create();

        $rejectedReq = CustomRequest::create([
            'guest_name' => 'Yuni',
            'phone' => '081300000005',
            'category_id' => $this->category->id,
            'description' => 'Taplak meja besar custom.',
            'status' => CustomRequestStatus::Diajukan,
        ]);

        Livewire::actingAs($admin)
            ->test(CustomRequestDetail::class, ['customRequest' => $rejectedReq])
            ->set('rejectReason', 'Jadwal produksi bulan ini sudah penuh.')
            ->call('reject')
            ->assertHasNoErrors();

        $rejectedReq->refresh();
        $this->assertSame(CustomRequestStatus::Ditolak, $rejectedReq->status);
        $this->assertSame('Jadwal produksi bulan ini sudah penuh.', $rejectedReq->admin_note);

        $signedUrl = URL::signedRoute('custom.offer', ['customRequest' => $rejectedReq->id]);
        $this->get($signedUrl)
            ->assertOk()
            ->assertSee('Jadwal produksi bulan ini sudah penuh.')
            ->assertDontSee('Setujui & Bayar DP');

        $cancelReq = CustomRequest::create([
            'guest_name' => 'Maya',
            'phone' => '081300000006',
            'category_id' => $this->category->id,
            'description' => 'Kupluk rajut custom.',
            'status' => CustomRequestStatus::PenawaranDikirim,
            'offered_price' => 110000,
            'offered_weight_gram' => 200,
        ]);

        Livewire::test(CustomRequestOffer::class, ['customRequest' => $cancelReq])
            ->call('cancelRequest');

        $this->assertSame(CustomRequestStatus::Dibatalkan, $cancelReq->fresh()->status);
    }
}
