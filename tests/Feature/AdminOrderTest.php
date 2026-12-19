<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentKind;
use App\Enums\PaymentStatus;
use App\Enums\ProductType;
use App\Exceptions\InvalidStatusTransition;
use App\Livewire\Admin\DashboardIndex;
use App\Livewire\Admin\OrderDetail;
use App\Livewire\Admin\OrdersIndex;
use App\Livewire\Admin\ShipmentsIndex;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\AdminOrderService;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminOrderTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->admin = User::factory()->admin()->create(['name' => 'Rania Putri']);
    }

    #[DataProvider('adminOrderPages')]
    public function test_halaman_pesanan_dan_pengiriman_hanya_untuk_admin(string $pathTemplate): void
    {
        $order = Order::factory()->create();
        $path = str_replace('{order}', (string) $order->id, $pathTemplate);

        $this->get($path)->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get($path)->assertForbidden();
        $this->actingAs($this->admin)->get($path)->assertOk();
    }

    public static function adminOrderPages(): array
    {
        return [
            ['/admin/orders'],
            ['/admin/orders/{order}'],
            ['/admin/shipments'],
        ];
    }

    public function test_daftar_pesanan_bisa_difilter_berdasarkan_status_tipe_dan_pencarian_kode(): void
    {
        Order::factory()->create([
            'code' => 'LC-261219-0001',
            'guest_name' => 'Nadia Putri',
            'type' => ProductType::Preorder,
            'status' => OrderStatus::MenungguDp,
        ]);
        Order::factory()->create([
            'code' => 'LC-261219-0002',
            'guest_name' => 'Alya Rahma',
            'type' => ProductType::Ready,
            'status' => OrderStatus::Lunas,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(OrdersIndex::class)
            ->assertSee('LC-261219-0001')
            ->assertSee('LC-261219-0002')
            ->set('search', '0001')
            ->assertSee('Nadia Putri')
            ->assertDontSee('Alya Rahma')
            ->call('resetFilters')
            ->set('type', ProductType::Ready->value)
            ->assertSee('Alya Rahma')
            ->assertDontSee('Nadia Putri')
            ->set('type', '')
            ->set('status', OrderStatus::MenungguDp->value)
            ->assertSee('Nadia Putri')
            ->assertDontSee('Alya Rahma');
    }

    public function test_alur_lengkap_pesanan_preorder_dari_menunggu_dp_sampai_selesai_lewat_panel_admin(): void
    {
        Setting::set('remaining_expiry_days', 4);

        $order = Order::factory()->create([
            'code' => 'LC-261219-0101',
            'guest_name' => 'Nadia Putri',
            'guest_phone' => '081234567890',
            'type' => ProductType::Preorder,
            'courier' => 'jne',
            'courier_service' => 'REG',
            'shipping_cost' => 16000,
            'subtotal' => 100000,
            'total' => 116000,
            'dp_amount' => 50000,
            'remaining_amount' => 66000,
            'status' => OrderStatus::MenungguDp,
        ]);
        $order->items()->create([
            'product_name' => 'Sarung Tumbler Rajut',
            'qty' => 1,
            'unit_price' => 100000,
            'line_total' => 100000,
        ]);
        $dpPayment = $order->payments()->create([
            'kind' => PaymentKind::Dp,
            'amount' => 50000,
            'method' => 'manual',
            'status' => PaymentStatus::Pending,
        ]);

        $this->actingAs($this->admin);

        $component = Livewire::test(OrderDetail::class, ['order' => $order]);

        // 1. menunggu_dp -> dp_dibayar (via verifikasi F10)
        $component->call('approvePayment', $dpPayment->id)->assertHasNoErrors()->assertSet('statusJustChanged', true);
        $order->refresh();
        $this->assertSame(OrderStatus::DpDibayar, $order->status);
        $this->assertNotNull($order->paid_dp_at);
        $this->assertSame(PaymentStatus::Paid, $order->payments()->where('kind', PaymentKind::Dp)->first()->status);

        // 2. dp_dibayar -> diproduksi
        $component->call('startProduction')->assertHasNoErrors();
        $this->assertSame(OrderStatus::Diproduksi, $order->fresh()->status);

        // 3. diproduksi -> foto_hasil_dikirim -> menunggu_pelunasan (+ payment remaining)
        $component->set('resultPhoto', UploadedFile::fake()->image('hasil.jpg', 500, 500))
            ->call('uploadResultPhoto')
            ->assertHasNoErrors();

        $order->refresh();
        $this->assertSame(OrderStatus::MenungguPelunasan, $order->status);
        $this->assertNotNull($order->result_photo_path);
        Storage::disk('public')->assertExists($order->result_photo_path);

        $remainingPayment = $order->payments()->where('kind', PaymentKind::Remaining)->first();
        $this->assertNotNull($remainingPayment);
        $this->assertSame(66000, $remainingPayment->amount);
        $this->assertSame(PaymentStatus::Pending, $remainingPayment->status);
        $this->assertNotNull($remainingPayment->expires_at);

        // 4. menunggu_pelunasan -> lunas (via verifikasi F10)
        $component->call('approvePayment', $remainingPayment->id)->assertHasNoErrors();
        $order->refresh();
        $this->assertSame(OrderStatus::Lunas, $order->status);
        $this->assertNotNull($order->paid_full_at);
        $this->assertSame(PaymentStatus::Paid, $remainingPayment->fresh()->status);

        // 5. lunas -> dikemas
        $component->call('markPacked')->assertHasNoErrors();
        $this->assertSame(OrderStatus::Dikemas, $order->fresh()->status);

        // 6. dikemas -> dikirim (+ kurir & resi + link WA)
        $component->set('courier', 'sicepat')
            ->set('courier_service', 'REG')
            ->set('tracking_number', 'SCP-99887766')
            ->call('shipOrder')
            ->assertHasNoErrors();

        $order->refresh();
        $this->assertSame(OrderStatus::Dikirim, $order->status);
        $this->assertSame('sicepat', $order->courier);
        $this->assertSame('SCP-99887766', $order->tracking_number);
        $this->assertNotNull($order->shipped_at);

        $waUrl = app(AdminOrderService::class)->whatsappUpdateUrl($order);
        $this->assertNotNull($waUrl);
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $waUrl);
        $this->assertStringContainsString('SCP-99887766', rawurldecode($waUrl));
        $this->assertStringContainsString('LC-261219-0101', rawurldecode($waUrl));

        // 7. dikirim -> selesai
        $component->call('markCompleted')->assertHasNoErrors();
        $order->refresh();
        $this->assertSame(OrderStatus::Selesai, $order->status);
        $this->assertNotNull($order->completed_at);
    }

    public function test_upload_foto_hasil_custom_menghitung_ulang_ongkir_berdasarkan_berat_aktual(): void
    {
        config(['rajaongkir.fake' => true]);
        Setting::set('origin_destination_id', '100');
        Setting::set('packaging_weight_gram', 150);

        $order = Order::factory()->create([
            'code' => 'LC-261219-0201',
            'type' => ProductType::Custom,
            'destination_id' => '200',
            'courier' => 'jne',
            'courier_service' => 'REG',
            'shipping_cost' => 16000,
            'subtotal' => 200000,
            'total' => 216000,
            'dp_amount' => 100000,
            'remaining_amount' => 116000,
            'status' => OrderStatus::Diproduksi,
        ]);

        $this->actingAs($this->admin);

        // Berat aktual 1800g + kemasan 150g = 1950g (2 kg di fakeCost JNE REG: 18000 * 2 = 36000)
        Livewire::test(OrderDetail::class, ['order' => $order])
            ->set('actual_weight_gram', '1800')
            ->call('recalculateShipping')
            ->assertSet('shipping_cost', '36000')
            ->set('resultPhoto', UploadedFile::fake()->image('custom-hasil.jpg', 500, 500))
            ->call('uploadResultPhoto')
            ->assertHasNoErrors();

        $order->refresh();
        $this->assertSame(OrderStatus::MenungguPelunasan, $order->status);
        $this->assertSame(1800, $order->actual_weight_gram);
        $this->assertSame(36000, $order->shipping_cost);
        $this->assertSame(236000, $order->total);
        $this->assertSame(136000, $order->remaining_amount);

        $remainingPayment = $order->payments()->where('kind', PaymentKind::Remaining)->first();
        $this->assertSame(136000, $remainingPayment->amount);
    }

    public function test_pembatalan_pesanan_ready_mengembalikan_stok_dan_menolak_pembayaran_pending(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'type' => ProductType::Ready,
            'stock' => 1,
        ]);

        $order = Order::factory()->create([
            'type' => ProductType::Ready,
            'status' => OrderStatus::MenungguPembayaran,
            'dp_amount' => 0,
            'remaining_amount' => 0,
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'qty' => 2,
            'unit_price' => 35000,
            'line_total' => 70000,
        ]);
        $payment = $order->payments()->create([
            'kind' => PaymentKind::Full,
            'amount' => 86000,
            'method' => 'manual',
            'status' => PaymentStatus::Pending,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(OrderDetail::class, ['order' => $order])
            ->set('cancel_reason', 'Pembeli meminta batal')
            ->call('cancelOrder')
            ->assertHasNoErrors();

        $this->assertSame(OrderStatus::Dibatalkan, $order->fresh()->status);
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertSame(PaymentStatus::Rejected, $payment->fresh()->status);
        $this->assertSame('Pembeli meminta batal', $payment->fresh()->reject_reason);
    }

    public function test_pembatalan_pesanan_preorder_mengembalikan_kuota_preorder_mingguan(): void
    {
        config(['rajaongkir.fake' => true]);
        Setting::set('weekly_preorder_quota', 1);
        Setting::set('origin_destination_id', '100');

        $category = Category::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'type' => ProductType::Preorder,
            'base_price' => 60000,
            'weight_gram' => 200,
            'is_active' => true,
        ]);

        $cart = app(CartService::class);
        $orderService = app(OrderService::class);

        $checkoutPayload = [
            'guest_name' => 'Pemesan Pertama',
            'guest_phone' => '081200000001',
            'address' => 'Jl. Mawar No. 1',
            'destination_id' => '200',
            'destination_label' => 'Depok, Sleman',
            'courier' => 'jne',
            'courier_service' => 'REG',
            'agreed_policy' => true,
        ];

        $cart->add($product, [], 1);
        $firstOrder = $orderService->createFromCart($checkoutPayload);

        // Kuota 1/1 penuh -> checkout kedua wajib ditolak
        $cart->add($product, [], 1);
        try {
            $orderService->createFromCart($checkoutPayload);
            $this->fail('Checkout kedua seharusnya ditolak saat kuota pre-order penuh.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Kuota pre-order minggu ini sudah penuh', $e->getMessage());
        }

        // Dashboard mencatat 1/1 terpakai (0 slot tersisa)
        $this->actingAs($this->admin);
        Livewire::test(DashboardIndex::class)
            ->assertViewHas('weeklyPreorderUsed', 1)
            ->assertViewHas('quotaRemaining', 0);

        // Batalkan pesanan pre-order pertama via panel admin
        Livewire::test(OrderDetail::class, ['order' => $firstOrder])
            ->set('cancel_reason', 'Slot dibatalkan pembeli')
            ->call('cancelOrder')
            ->assertHasNoErrors();

        $this->assertSame(OrderStatus::Dibatalkan, $firstOrder->fresh()->status);

        // Kuota mingguan kembali 0/1 (1 slot tersisa)
        Livewire::test(DashboardIndex::class)
            ->assertViewHas('weeklyPreorderUsed', 0)
            ->assertViewHas('quotaRemaining', 1);

        // Checkout pre-order baru sekarang berhasil lagi memakai slot yang kembali
        $secondOrder = $orderService->createFromCart(array_merge($checkoutPayload, [
            'guest_name' => 'Pemesan Kedua',
        ]));

        $this->assertSame(OrderStatus::MenungguDp, $secondOrder->status);
    }

    #[DataProvider('invalidActionCases')]
    public function test_transisi_status_tidak_valid_ditolak_di_service_dan_livewire(
        ProductType $type,
        OrderStatus $initialStatus,
        string $action,
    ): void {
        $order = Order::factory()->create([
            'type' => $type,
            'status' => $initialStatus,
        ]);

        $service = app(AdminOrderService::class);

        try {
            match ($action) {
                'startProduction' => $service->startProduction($order->id),
                'markPacked' => $service->markPacked($order->id),
                'markCompleted' => $service->markCompleted($order->id),
                'cancelOrder' => $service->cancelOrder($order->id),
                'uploadResultPhoto' => $service->uploadResultPhoto($order->id, UploadedFile::fake()->image('x.jpg', 200, 200)),
            };
            $this->fail("Transisi tidak valid ({$action} dari {$initialStatus->value}) seharusnya ditolak.");
        } catch (InvalidStatusTransition) {
            $this->assertSame($initialStatus, $order->fresh()->status);
        }

        $this->actingAs($this->admin);
        $component = Livewire::test(OrderDetail::class, ['order' => $order]);

        if ($action === 'uploadResultPhoto') {
            $component->set('resultPhoto', UploadedFile::fake()->image('x.jpg', 200, 200));
        }

        $component->call($action)->assertDispatched('toast');
        $this->assertSame($initialStatus, $order->fresh()->status);
    }

    public static function invalidActionCases(): array
    {
        return [
            'belum dp langsung produksi' => [ProductType::Preorder, OrderStatus::MenungguDp, 'startProduction'],
            'sedang produksi langsung dikemas' => [ProductType::Preorder, OrderStatus::Diproduksi, 'markPacked'],
            'dikemas dibatalkan' => [ProductType::Ready, OrderStatus::Dikemas, 'cancelOrder'],
            'selesai dibatalkan' => [ProductType::Preorder, OrderStatus::Selesai, 'cancelOrder'],
            'ready stock upload foto hasil' => [ProductType::Ready, OrderStatus::Diproduksi, 'uploadResultPhoto'],
        ];
    }

    public function test_halaman_pengiriman_dan_resi_dapat_mengemas_input_resi_dan_selesai(): void
    {
        $order = Order::factory()->create([
            'code' => 'LC-261219-0301',
            'guest_name' => 'Gita Maharani',
            'guest_phone' => '081299998888',
            'type' => ProductType::Ready,
            'status' => OrderStatus::Lunas,
            'dp_amount' => 0,
            'remaining_amount' => 0,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(ShipmentsIndex::class)
            ->assertSee('LC-261219-0301')
            ->call('markPacked', $order->id)
            ->assertHasNoErrors()
            ->call('openShipForm', $order->id)
            ->set('courier', 'jnt')
            ->set('courier_service', 'EZ')
            ->set('tracking_number', 'JP9876543210')
            ->call('submitShipment')
            ->assertHasNoErrors()
            ->assertSee('Kirim Update via WA')
            ->call('markCompleted', $order->id)
            ->assertHasNoErrors();

        $order->refresh();
        $this->assertSame(OrderStatus::Selesai, $order->status);
        $this->assertSame('jnt', $order->courier);
        $this->assertSame('JP9876543210', $order->tracking_number);
    }
}
