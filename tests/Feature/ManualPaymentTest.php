<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentKind;
use App\Enums\PaymentStatus;
use App\Enums\ProductType;
use App\Exceptions\InvalidStatusTransition;
use App\Jobs\ExpireUnpaidPayments;
use App\Livewire\Admin\DashboardIndex;
use App\Livewire\Admin\PaymentsIndex;
use App\Livewire\Shop\ManualPayment;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\AdminOrderService;
use App\Services\PaymentService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ManualPaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->admin = User::factory()->admin()->create(['name' => 'Rania Putri']);
    }

    public function test_halaman_bayar_menampilkan_rekening_qris_nominal_dan_tidak_membocorkan_alamat_atau_hp(): void
    {
        Storage::disk('public')->put('settings/qris.webp', 'fake-qris');
        Setting::set('qris_image', 'settings/qris.webp');
        Setting::set('bank_accounts', [
            ['bank' => 'BCA', 'number' => '1122334455', 'name' => 'Loopie Carry'],
        ]);

        $order = Order::factory()->create([
            'code' => 'LC-261219-0401',
            'guest_name' => 'Nadia Rahasia',
            'guest_phone' => '081298765432',
            'guest_email' => 'nadia.rahasia@contoh.test',
            'shipping_address' => [
                'recipient' => 'Nadia Rahasia',
                'phone' => '081298765432',
                'address' => 'Jl. Rahasia Negara No. 99',
                'destination_label' => 'Depok, Sleman, DI Yogyakarta',
                'postal_code' => '55281',
            ],
            'type' => ProductType::Preorder,
            'dp_amount' => 55000,
            'status' => OrderStatus::MenungguDp,
        ]);
        $order->items()->create([
            'product_name' => 'Sarung Tumbler Rajut',
            'qty' => 1,
            'unit_price' => 110000,
            'line_total' => 110000,
        ]);
        $order->payments()->create([
            'kind' => PaymentKind::Dp,
            'amount' => 55000,
            'method' => 'manual',
            'status' => PaymentStatus::Pending,
            'expires_at' => now()->addHours(24),
        ]);

        $this->get(route('payment.show', $order->code))
            ->assertOk()
            ->assertSee('LC-261219-0401')
            ->assertSee('Rp55.000')
            ->assertSee('BCA')
            ->assertSee('1122334455')
            ->assertSee('settings/qris.webp')
            ->assertDontSee('081298765432')
            ->assertDontSee('Jl. Rahasia Negara No. 99')
            ->assertDontSee('nadia.rahasia@contoh.test');
    }

    public function test_pembeli_unggah_bukti_tersimpan_di_storage_privat_dan_tidak_bisa_diakses_publik(): void
    {
        $order = Order::factory()->create([
            'code' => 'LC-261219-0402',
            'type' => ProductType::Preorder,
            'dp_amount' => 50000,
            'status' => OrderStatus::MenungguDp,
        ]);
        $payment = $order->payments()->create([
            'kind' => PaymentKind::Dp,
            'amount' => 50000,
            'method' => 'manual',
            'status' => PaymentStatus::Pending,
            'expires_at' => now()->addHours(24),
        ]);

        Livewire::test(ManualPayment::class, ['order' => $order])
            ->set('proof', UploadedFile::fake()->image('bukti-transfer.png', 600, 800))
            ->call('submitProof')
            ->assertHasNoErrors()
            ->assertDispatched('toast');

        $payment->refresh();
        $this->assertSame(PaymentStatus::MenungguVerifikasi, $payment->status);
        $this->assertNotNull($payment->proof_path);
        $this->assertStringStartsWith('payment-proofs/', $payment->proof_path);

        Storage::disk('local')->assertExists($payment->proof_path);
        Storage::disk('public')->assertMissing($payment->proof_path);

        $publicResponse = $this->get('/storage/'.$payment->proof_path);
        $this->assertContains($publicResponse->status(), [403, 404]);
    }

    public function test_upload_bukti_menolak_file_bukan_gambar_dan_ukuran_terlalu_besar(): void
    {
        $order = Order::factory()->create([
            'status' => OrderStatus::MenungguDp,
        ]);
        $order->payments()->create([
            'kind' => PaymentKind::Dp,
            'amount' => 50000,
            'method' => 'manual',
            'status' => PaymentStatus::Pending,
            'expires_at' => now()->addHours(24),
        ]);

        Livewire::test(ManualPayment::class, ['order' => $order])
            ->set('proof', UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'))
            ->call('submitProof')
            ->assertHasErrors(['proof']);

        Livewire::test(ManualPayment::class, ['order' => $order])
            ->set('proof', UploadedFile::fake()->image('terlalu-besar.jpg')->size(6000))
            ->call('submitProof')
            ->assertHasErrors(['proof']);
    }

    public function test_halaman_pembayaran_admin_dan_rute_bukti_privat_terlindungi_role_admin(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::MenungguDp]);
        $payment = $order->payments()->create([
            'kind' => PaymentKind::Dp,
            'amount' => 50000,
            'method' => 'manual',
            'status' => PaymentStatus::Pending,
            'expires_at' => now()->addHours(24),
        ]);

        $payment = app(PaymentService::class)->uploadProof(
            $order->id,
            UploadedFile::fake()->image('bukti.jpg', 400, 400)
        );

        $customer = User::factory()->create();

        $this->get(route('admin.payments.index'))->assertRedirect('/login');
        $this->get(route('admin.payments.proof', $payment))->assertRedirect('/login');

        $this->actingAs($customer)->get(route('admin.payments.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.payments.proof', $payment))->assertForbidden();

        $this->actingAs($this->admin)->get(route('admin.payments.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.payments.proof', $payment))->assertOk();
    }

    public function test_admin_terima_bukti_dp_mengubah_status_ke_dp_dibayar_dan_pelunasan_ke_lunas(): void
    {
        $order = Order::factory()->create([
            'code' => 'LC-261219-0403',
            'type' => ProductType::Preorder,
            'dp_amount' => 50000,
            'remaining_amount' => 66000,
            'status' => OrderStatus::MenungguDp,
        ]);
        $dpPayment = $order->payments()->create([
            'kind' => PaymentKind::Dp,
            'amount' => 50000,
            'method' => 'manual',
            'status' => PaymentStatus::MenungguVerifikasi,
            'expires_at' => now()->addHours(24),
        ]);

        $this->actingAs($this->admin);

        Livewire::test(PaymentsIndex::class)
            ->assertSee('LC-261219-0403')
            ->call('approve', $dpPayment->id)
            ->assertHasNoErrors()
            ->assertDispatched('toast');

        $order->refresh();
        $this->assertSame(OrderStatus::DpDibayar, $order->status);
        $this->assertNotNull($order->paid_dp_at);
        $this->assertSame(PaymentStatus::Paid, $dpPayment->fresh()->status);
        $this->assertNotNull($dpPayment->fresh()->paid_at);

        // Simulasikan tahap pelunasan setelah produksi & foto hasil
        $order->transitionTo(OrderStatus::Diproduksi);
        $order->transitionTo(OrderStatus::FotoHasilDikirim);
        $order->transitionTo(OrderStatus::MenungguPelunasan);
        $remainingPayment = $order->payments()->create([
            'kind' => PaymentKind::Remaining,
            'amount' => 66000,
            'method' => 'manual',
            'status' => PaymentStatus::MenungguVerifikasi,
            'expires_at' => now()->addDays(3),
        ]);

        Livewire::test(PaymentsIndex::class)
            ->call('approve', $remainingPayment->id)
            ->assertHasNoErrors();

        $order->refresh();
        $this->assertSame(OrderStatus::Lunas, $order->status);
        $this->assertNotNull($order->paid_full_at);
        $this->assertSame(PaymentStatus::Paid, $remainingPayment->fresh()->status);
    }

    public function test_admin_tolak_bukti_dengan_alasan_dan_pembeli_bisa_unggah_ulang(): void
    {
        $order = Order::factory()->create([
            'code' => 'LC-261219-0404',
            'status' => OrderStatus::MenungguDp,
        ]);
        $order->payments()->create([
            'kind' => PaymentKind::Dp,
            'amount' => 50000,
            'method' => 'manual',
            'status' => PaymentStatus::Pending,
            'expires_at' => now()->addHours(12),
        ]);

        $payment = app(PaymentService::class)->uploadProof(
            $order->id,
            UploadedFile::fake()->image('buram.jpg', 300, 300)
        );

        $this->actingAs($this->admin);

        Livewire::test(PaymentsIndex::class)
            ->call('openRejectForm', $payment->id)
            ->set('rejectReason', 'Foto bukti buram dan nominal terpotong.')
            ->call('submitReject')
            ->assertHasNoErrors();

        $this->assertSame(PaymentStatus::Rejected, $payment->fresh()->status);
        $this->assertSame('Foto bukti buram dan nominal terpotong.', $payment->fresh()->reject_reason);
        $this->assertSame(OrderStatus::MenungguDp, $order->fresh()->status);

        // Pembeli membuka halaman /bayar melihat alasan penolakan dan bisa mengunggah ulang
        $this->get(route('payment.show', $order->code))
            ->assertOk()
            ->assertSee('Foto bukti buram dan nominal terpotong.');

        Livewire::test(ManualPayment::class, ['order' => $order])
            ->set('proof', UploadedFile::fake()->image('jelas.jpg', 500, 500))
            ->call('submitProof')
            ->assertHasNoErrors();

        $latest = $order->payments()->latest('id')->first();
        $this->assertNotSame($payment->id, $latest->id);
        $this->assertSame(PaymentStatus::MenungguVerifikasi, $latest->status);
    }

    public function test_job_expire_unpaid_payments_dengan_batas_2_menit_mengubah_status_dan_mengembalikan_stok_dan_kuota(): void
    {
        Setting::set('weekly_preorder_quota', 2);

        $category = Category::factory()->create();
        $readyProduct = Product::factory()->create([
            'category_id' => $category->id,
            'type' => ProductType::Ready,
            'stock' => 2,
        ]);

        $deadline = now()->addMinutes(2);

        // 1. Ready stock menunggu pembayaran (batas 2 menit)
        $readyOrder = Order::factory()->create([
            'type' => ProductType::Ready,
            'status' => OrderStatus::MenungguPembayaran,
            'dp_amount' => 0,
            'remaining_amount' => 0,
        ]);
        $readyOrder->items()->create([
            'product_id' => $readyProduct->id,
            'product_name' => $readyProduct->name,
            'qty' => 3,
            'unit_price' => 35000,
            'line_total' => 105000,
        ]);
        $readyPayment = $readyOrder->payments()->create([
            'kind' => PaymentKind::Full,
            'amount' => 121000,
            'method' => 'manual',
            'status' => PaymentStatus::Pending,
            'expires_at' => $deadline,
        ]);

        // 2. Pre-order menunggu DP (batas 2 menit)
        $preorderOrder = Order::factory()->create([
            'type' => ProductType::Preorder,
            'status' => OrderStatus::MenungguDp,
        ]);
        $preorderPayment = $preorderOrder->payments()->create([
            'kind' => PaymentKind::Dp,
            'amount' => 50000,
            'method' => 'manual',
            'status' => PaymentStatus::Pending,
            'expires_at' => $deadline,
        ]);

        // 3. Pre-order menunggu pelunasan (telat pelunasan -> dibatalkan)
        $remainingOrder = Order::factory()->create([
            'type' => ProductType::Preorder,
            'status' => OrderStatus::MenungguPelunasan,
        ]);
        $remainingPayment = $remainingOrder->payments()->create([
            'kind' => PaymentKind::Remaining,
            'amount' => 66000,
            'method' => 'manual',
            'status' => PaymentStatus::Pending,
            'expires_at' => $deadline,
        ]);

        // 4. Pre-order yang sudah unggah bukti (menunggu_verifikasi) -> TIDAK boleh kedaluwarsa otomatis
        $verifyingOrder = Order::factory()->create([
            'type' => ProductType::Preorder,
            'status' => OrderStatus::MenungguDp,
        ]);
        $verifyingPayment = $verifyingOrder->payments()->create([
            'kind' => PaymentKind::Dp,
            'amount' => 50000,
            'method' => 'manual',
            'status' => PaymentStatus::MenungguVerifikasi,
            'proof_path' => 'payment-proofs/contoh.webp',
            'expires_at' => $deadline,
        ]);

        // Sebelum 2 menit habis, job belum mengedaluwarsakan apa pun
        ExpireUnpaidPayments::dispatchSync();
        $this->assertSame(OrderStatus::MenungguPembayaran, $readyOrder->fresh()->status);
        $this->assertSame(2, $readyProduct->fresh()->stock);

        // Lewati batas waktu 2 menit
        $this->travel(3)->minutes();
        ExpireUnpaidPayments::dispatchSync();

        $this->assertSame(PaymentStatus::Expired, $readyPayment->fresh()->status);
        $this->assertSame(OrderStatus::Kedaluwarsa, $readyOrder->fresh()->status);
        $this->assertSame(5, $readyProduct->fresh()->stock);

        $this->assertSame(PaymentStatus::Expired, $preorderPayment->fresh()->status);
        $this->assertSame(OrderStatus::Kedaluwarsa, $preorderOrder->fresh()->status);

        $this->assertSame(PaymentStatus::Expired, $remainingPayment->fresh()->status);
        $this->assertSame(OrderStatus::Dibatalkan, $remainingOrder->fresh()->status);

        // Yang menunggu verifikasi tetap aman
        $this->assertSame(PaymentStatus::MenungguVerifikasi, $verifyingPayment->fresh()->status);
        $this->assertSame(OrderStatus::MenungguDp, $verifyingOrder->fresh()->status);

        // Kuota pre-order hanya menghitung 1 pesanan aktif (verifyingOrder); 2 pesanan kedaluwarsa/batal bebas kembali
        $this->actingAs($this->admin);
        Livewire::test(DashboardIndex::class)
            ->assertViewHas('weeklyPreorderUsed', 1)
            ->assertViewHas('quotaRemaining', 1);
    }

    public function test_expire_overdue_idempotent_dan_tidak_mengembalikan_stok_ganda_saat_bersinggungan_dengan_pembatalan(): void
    {
        $category = Category::factory()->create();
        $productA = Product::factory()->create([
            'category_id' => $category->id,
            'type' => ProductType::Ready,
            'stock' => 2,
        ]);
        $productB = Product::factory()->create([
            'category_id' => $category->id,
            'type' => ProductType::Ready,
            'stock' => 4,
        ]);

        // Skenario A: expireOverdue dipanggil berkali-kali
        $orderA = Order::factory()->create([
            'type' => ProductType::Ready,
            'status' => OrderStatus::MenungguPembayaran,
        ]);
        $orderA->items()->create([
            'product_id' => $productA->id,
            'product_name' => $productA->name,
            'qty' => 3,
            'unit_price' => 30000,
            'line_total' => 90000,
        ]);
        $orderA->payments()->create([
            'kind' => PaymentKind::Full,
            'amount' => 106000,
            'method' => 'manual',
            'status' => PaymentStatus::Pending,
            'expires_at' => now()->subMinute(),
        ]);

        $paymentService = app(PaymentService::class);
        $adminOrderService = app(AdminOrderService::class);

        $this->assertSame(1, $paymentService->expireOverdue());
        $this->assertSame(0, $paymentService->expireOverdue());
        $this->assertSame(5, $productA->fresh()->stock);

        // Setelah kedaluwarsa, mencoba cancelOrder lewat F11 ditolak dan stok tetap 5
        try {
            $adminOrderService->cancelOrder($orderA->id);
            $this->fail('Pesanan kedaluwarsa seharusnya tidak bisa dibatalkan.');
        } catch (InvalidStatusTransition) {
            $this->assertSame(5, $productA->fresh()->stock);
        }

        // Skenario B: Admin membatalkan pesanan (F11) lebih dulu saat payment sudah lewat batas waktu
        $orderB = Order::factory()->create([
            'type' => ProductType::Ready,
            'status' => OrderStatus::MenungguPembayaran,
        ]);
        $orderB->items()->create([
            'product_id' => $productB->id,
            'product_name' => $productB->name,
            'qty' => 2,
            'unit_price' => 30000,
            'line_total' => 60000,
        ]);
        $paymentB = $orderB->payments()->create([
            'kind' => PaymentKind::Full,
            'amount' => 76000,
            'method' => 'manual',
            'status' => PaymentStatus::Pending,
            'expires_at' => now()->subMinute(),
        ]);

        $adminOrderService->cancelOrder($orderB->id, 'Dibatalkan admin');
        $this->assertSame(OrderStatus::Dibatalkan, $orderB->fresh()->status);
        $this->assertSame(PaymentStatus::Rejected, $paymentB->fresh()->status);
        $this->assertSame(6, $productB->fresh()->stock);

        // Ketika expireOverdue berjalan setelahnya, stok tidak bertambah lagi
        $this->assertSame(0, $paymentService->expireOverdue());
        $this->assertSame(6, $productB->fresh()->stock);
    }

    public function test_scheduler_terdaftar_untuk_expire_unpaid_payments(): void
    {
        $events = collect(app(Schedule::class)->events());

        $found = $events->contains(
            fn ($event) => str_contains((string) $event->description, ExpireUnpaidPayments::class)
                && $event->expression === '* * * * *'
        );

        $this->assertTrue($found, 'Job ExpireUnpaidPayments belum terdaftar di scheduler.');
    }
}
