<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentKind;
use App\Enums\PaymentStatus;
use App\Enums\ProductType;
use App\Livewire\Admin\DashboardIndex;
use App\Livewire\Admin\SettingsIndex;
use App\Models\Category;
use App\Models\CustomRequest;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Services\ShippingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminDashboardSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->admin = User::factory()->admin()->create(['name' => 'Rania Putri']);
    }

    #[DataProvider('adminPages')]
    public function test_halaman_dashboard_dan_pengaturan_hanya_untuk_admin(string $path): void
    {
        $this->get($path)->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get($path)->assertForbidden();
        $this->actingAs($this->admin)->get($path)->assertOk();
    }

    public static function adminPages(): array
    {
        return [
            ['/admin'],
            ['/admin/settings'],
        ];
    }

    public function test_dashboard_menampilkan_statistik_kuota_request_custom_dan_pesanan_terbaru(): void
    {
        Setting::set('weekly_preorder_quota', 5);

        $category = Category::factory()->create(['slug' => 'tas']);

        // 1. Pre-order minggu & bulan ini: menunggu DP
        $orderWaitingDp = Order::factory()->create([
            'code' => 'LC-261212-0001',
            'guest_name' => 'Nadia Putri',
            'type' => ProductType::Preorder,
            'status' => OrderStatus::MenungguDp,
            'total' => 116000,
        ]);
        $orderWaitingDp->items()->create([
            'product_name' => 'Sarung Tumbler Rajut',
            'qty' => 1,
            'unit_price' => 100000,
            'line_total' => 100000,
        ]);
        $orderWaitingDp->payments()->create([
            'kind' => PaymentKind::Dp,
            'amount' => 50000,
            'method' => 'manual',
            'status' => PaymentStatus::Pending,
        ]);

        // 2. Pre-order minggu & bulan ini: sedang diproduksi (DP sudah lunas)
        $orderProduction = Order::factory()->create([
            'code' => 'LC-261212-0002',
            'guest_name' => 'Dewi Lestari',
            'type' => ProductType::Preorder,
            'status' => OrderStatus::Diproduksi,
            'total' => 216000,
        ]);
        $orderProduction->items()->create([
            'product_name' => 'Mini Crochet Bag',
            'qty' => 2,
            'unit_price' => 100000,
            'line_total' => 200000,
        ]);
        $orderProduction->payments()->create([
            'kind' => PaymentKind::Dp,
            'amount' => 100000,
            'method' => 'manual',
            'status' => PaymentStatus::Paid,
            'paid_at' => now(),
        ]);

        // 3. Ready stock bulan ini: lunas
        $orderReady = Order::factory()->create([
            'code' => 'LC-261212-0003',
            'guest_name' => 'Alya Rahma',
            'type' => ProductType::Ready,
            'status' => OrderStatus::Lunas,
            'total' => 85000,
        ]);
        $orderReady->payments()->create([
            'kind' => PaymentKind::Full,
            'amount' => 85000,
            'method' => 'manual',
            'status' => PaymentStatus::Paid,
            'paid_at' => now(),
        ]);

        // 4. Pesanan dibatalkan bulan ini (tidak dihitung di pesanan bulan ini & kuota)
        Order::factory()->create([
            'code' => 'LC-261212-0004',
            'type' => ProductType::Preorder,
            'status' => OrderStatus::Dibatalkan,
        ]);

        // 5. Pesanan & pembayaran bulan lalu (tidak dihitung di statistik bulan ini)
        $lastMonth = now()->subMonthNoOverflow();
        $oldOrder = Order::factory()->create([
            'code' => 'LC-261101-0099',
            'type' => ProductType::Preorder,
            'status' => OrderStatus::Selesai,
            'created_at' => $lastMonth,
            'updated_at' => $lastMonth,
        ]);
        $oldOrder->payments()->create([
            'kind' => PaymentKind::Full,
            'amount' => 300000,
            'method' => 'manual',
            'status' => PaymentStatus::Paid,
            'paid_at' => $lastMonth,
        ]);

        // Request custom: 2 diajukan (baru), 1 ditinjau
        foreach (['diajukan', 'diajukan', 'ditinjau'] as $index => $status) {
            CustomRequest::create([
                'guest_name' => 'Pemesan '.$index,
                'phone' => '08120000100'.$index,
                'category_id' => $category->id,
                'description' => 'Request motif bunga',
                'colors' => 'Pink',
                'size_note' => 'Sedang',
                'status' => $status,
            ]);
        }

        $this->actingAs($this->admin);

        Livewire::test(DashboardIndex::class)
            ->assertViewHas('monthlyOrdersCount', 3)
            ->assertViewHas('monthlyRevenue', 185000)
            ->assertViewHas('waitingDpCount', 1)
            ->assertViewHas('inProductionCount', 1)
            ->assertViewHas('weeklyPreorderUsed', 2)
            ->assertViewHas('weeklyQuotaLimit', 5)
            ->assertViewHas('quotaRemaining', 3)
            ->assertViewHas('newCustomRequestsCount', 2)
            ->assertSee('LC-261212-0001')
            ->assertSee('Nadia Putri')
            ->assertSee('Sarung Tumbler Rajut')
            ->assertSee('Rp185.000')
            ->assertSee('2/5')
            ->assertSee('2 Baru');
    }

    public function test_pengaturan_dapat_disimpan_dan_langsung_memperbarui_cache_setting(): void
    {
        Setting::set('dp_percent', 50);
        Setting::set('bank_accounts', [['bank' => 'BCA', 'number' => '0000000000', 'name' => 'Loopie Carry']]);

        $this->actingAs($this->admin);

        Livewire::test(SettingsIndex::class)
            ->set('dp_percent', '40')
            ->set('weekly_preorder_quota', '15')
            ->set('dp_expiry_hours', '12')
            ->set('remaining_expiry_days', '5')
            ->set('packaging_weight_gram', '200')
            ->set('free_revisions', '2')
            ->set('cancellation_policy', 'DP kembali 50% sebelum proses rajut.')
            ->set('admin_whatsapp', '081234567890')
            ->set('origin_address', 'Jl. Kaliurang Km 7, Sleman')
            ->call('addBankAccount')
            ->set('bank_accounts.0.bank', 'BCA')
            ->set('bank_accounts.0.number', '1122334455')
            ->set('bank_accounts.0.name', 'Rania Putri')
            ->set('bank_accounts.1.bank', 'Mandiri')
            ->set('bank_accounts.1.number', '9988776655')
            ->set('bank_accounts.1.name', 'Loopie Carry')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('toast');

        $this->assertSame(40, setting('dp_percent'));
        $this->assertSame(15, setting('weekly_preorder_quota'));
        $this->assertSame(12, setting('dp_expiry_hours'));
        $this->assertSame(5, setting('remaining_expiry_days'));
        $this->assertSame(200, setting('packaging_weight_gram'));
        $this->assertSame(2, setting('free_revisions'));
        $this->assertSame('DP kembali 50% sebelum proses rajut.', setting('cancellation_policy'));
        $this->assertSame('6281234567890', setting('admin_whatsapp'));
        $this->assertSame('Jl. Kaliurang Km 7, Sleman', setting('origin_address'));
        $this->assertCount(2, setting('bank_accounts'));
        $this->assertSame('Mandiri', setting('bank_accounts')[1]['bank']);
    }

    public function test_pengaturan_bisa_mencari_dan_memilih_lokasi_asal_rajaongkir(): void
    {
        config(['rajaongkir.fake' => true]);

        $this->actingAs($this->admin);

        $component = Livewire::test(SettingsIndex::class)
            ->set('admin_whatsapp', '6281234567890')
            ->set('cancellation_policy', 'Aturan pembatalan.')
            ->set('bank_accounts', [['bank' => 'BCA', 'number' => '1234567890', 'name' => 'Loopie Carry']])
            ->set('destinationSearch', 'Depok')
            ->assertSet('destinationSearched', true);

        $results = $component->get('destinationResults');
        $this->assertNotEmpty($results);

        $component->call('selectDestination', 0)
            ->assertSet('origin_destination_id', $results[0]['id'])
            ->assertSet('origin_destination_label', $results[0]['label'])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame($results[0]['id'], app(ShippingService::class)->originDestinationId());
    }

    public function test_pengaturan_validasi_gagal_menolak_input_tidak_valid(): void
    {
        Setting::set('dp_percent', 50);

        $this->actingAs($this->admin);

        Livewire::test(SettingsIndex::class)
            ->set('dp_percent', '150')
            ->set('admin_whatsapp', '123')
            ->set('bank_accounts', [['bank' => '', 'number' => '', 'name' => '']])
            ->call('save')
            ->assertHasErrors([
                'dp_percent',
                'admin_whatsapp',
                'bank_accounts.0.bank',
                'bank_accounts.0.number',
                'bank_accounts.0.name',
            ]);

        $this->assertSame(50, setting('dp_percent'));
    }

    public function test_pengaturan_bisa_unggah_dan_hapus_gambar_qris(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(SettingsIndex::class)
            ->set('admin_whatsapp', '6281234567890')
            ->set('cancellation_policy', 'Aturan pembatalan.')
            ->set('bank_accounts', [['bank' => 'BCA', 'number' => '1234567890', 'name' => 'Loopie Carry']])
            ->set('qrisUpload', UploadedFile::fake()->image('qris.png', 400, 400))
            ->call('save')
            ->assertHasNoErrors();

        $storedPath = setting('qris_image');
        $this->assertIsString($storedPath);
        $this->assertStringStartsWith('settings/', $storedPath);
        Storage::disk('public')->assertExists($storedPath);

        Livewire::test(SettingsIndex::class)
            ->call('removeQrisImage')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNull(setting('qris_image'));
        Storage::disk('public')->assertMissing($storedPath);
    }
}
