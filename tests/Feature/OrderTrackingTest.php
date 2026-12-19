<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentKind;
use App\Enums\PaymentStatus;
use App\Enums\ProductType;
use App\Livewire\Shop\OrderTracking;
use App\Models\Order;
use App\Services\OrderTrackingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class OrderTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (empty(config('app.key'))) {
            config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
        }

        RateLimiter::clear('order-tracking:127.0.0.1');
        RateLimiter::clear('order-tracking:10.0.0.2');
    }

    private function createPreorderWaitingRemaining(): Order
    {
        $order = Order::factory()->create([
            'code' => 'LC-261219-0042',
            'guest_name' => 'Rahma Pribadi',
            'guest_phone' => '+62 812-3456-7890',
            'guest_email' => 'rahasia@example.test',
            'shipping_address' => [
                'recipient' => 'Rahma Pribadi',
                'address' => 'Jl. Rahasia No. 99 Yogyakarta',
                'destination_label' => 'Depok, Sleman',
                'postal_code' => '55281',
            ],
            'type' => ProductType::Preorder,
            'courier' => 'sicepat',
            'courier_service' => 'REG',
            'etd' => '2-3 hari',
            'shipping_cost' => 16000,
            'subtotal' => 100000,
            'total' => 116000,
            'dp_amount' => 50000,
            'remaining_amount' => 66000,
            'status' => OrderStatus::MenungguPelunasan,
            'result_photo_path' => 'orders/results/hasil-rajut.webp',
            'tracking_number' => 'SC123456789ID',
            'paid_dp_at' => now()->subDays(2),
        ]);

        $order->items()->create([
            'product_name' => 'Sarung Tumbler Pink',
            'selected_options' => [['option' => 'Ukuran', 'value' => '750ml', 'extra_price' => 5000]],
            'qty' => 2,
            'unit_price' => 50000,
            'line_total' => 100000,
        ]);

        $order->payments()->create([
            'kind' => PaymentKind::Dp,
            'amount' => 50000,
            'method' => 'manual',
            'status' => PaymentStatus::Paid,
            'proof_path' => 'payment-proofs/rahasia-dp.webp',
            'paid_at' => now()->subDays(2),
        ]);

        $order->payments()->create([
            'kind' => PaymentKind::Remaining,
            'amount' => 66000,
            'method' => 'manual',
            'status' => PaymentStatus::Pending,
            'expires_at' => now()->addDays(2),
        ]);

        return $order;
    }

    public function test_parameter_kode_saja_tidak_merender_detail_pesanan(): void
    {
        $order = $this->createPreorderWaitingRemaining();

        $this->get(route('tracking', ['kode' => $order->code]))
            ->assertOk()
            ->assertSee('Lacak Pesananmu')
            ->assertDontSee('Timeline Status')
            ->assertDontSee('Sarung Tumbler Pink')
            ->assertDontSee('SC123456789ID')
            ->assertDontSee('Jl. Rahasia No. 99 Yogyakarta');
    }

    public function test_tamu_bisa_melacak_pesanan_dan_membayar_pelunasan_tanpa_membocorkan_data_pribadi(): void
    {
        $order = $this->createPreorderWaitingRemaining();

        Livewire::test(OrderTracking::class)
            ->set('code', $order->code)
            ->set('phone', '0812-3456-7890')
            ->call('search')
            ->assertHasNoErrors()
            ->assertSet('lookupError', '')
            ->assertSee('Timeline Status')
            ->assertSee('Foto Hasil Rajutan')
            ->assertSee('/storage/orders/results/hasil-rajut.webp')
            ->assertSee('Sarung Tumbler Pink')
            ->assertSee('750ml')
            ->assertSee('Bayar Pelunasan')
            ->assertSee(route('payment.show', $order->code))
            ->assertSee('SICEPAT REG')
            ->assertSee('SC123456789ID')
            // Data pribadi dan file bukti privat tidak boleh tampil.
            ->assertDontSee('Jl. Rahasia No. 99 Yogyakarta')
            ->assertDontSee('rahasia@example.test')
            ->assertDontSee('Rahma Pribadi')
            ->assertDontSee('rahasia-dp.webp');
    }

    public function test_normalisasi_nomor_hp_mendukung_berbagai_format_dan_menolak_substring(): void
    {
        $order = $this->createPreorderWaitingRemaining();
        $service = app(OrderTrackingService::class);

        $this->assertSame('6281234567890', $service->normalizePhone('0812-3456-7890'));
        $this->assertSame('6281234567890', $service->normalizePhone('+62 812 3456 7890'));

        foreach (['081234567890', '0812-3456-7890', '+62 812 3456 7890', '62812 3456-7890'] as $variant) {
            RateLimiter::clear('order-tracking:127.0.0.1');

            Livewire::test(OrderTracking::class)
                ->set('code', strtolower($order->code))
                ->set('phone', $variant)
                ->call('search')
                ->assertSet('verifiedOrderId', $order->id)
                ->assertSee('Sarung Tumbler Pink');
        }

        // Potongan substring nomor HP atau kode tidak boleh cocok (tidak memakai LIKE).
        RateLimiter::clear('order-tracking:127.0.0.1');
        Livewire::test(OrderTracking::class)
            ->set('code', $order->code)
            ->set('phone', '08123456')
            ->call('search')
            ->assertSet('verifiedOrderId', null)
            ->assertSee(OrderTrackingService::NOT_FOUND_MESSAGE);
    }

    public function test_tamu_b_tidak_bisa_membuka_pesanan_tamu_a_dan_error_identik_untuk_kode_atau_hp_salah(): void
    {
        $orderA = $this->createPreorderWaitingRemaining();
        Order::factory()->create([
            'code' => 'LC-261219-0099',
            'guest_phone' => '089988776655',
        ]);

        // Tamu B memakai kodenya Tamu A dengan HP Tamu B.
        $wrongPhone = Livewire::test(OrderTracking::class)
            ->set('code', $orderA->code)
            ->set('phone', '089988776655')
            ->call('search')
            ->assertSet('verifiedOrderId', null)
            ->assertDontSee('Sarung Tumbler Pink');

        // Kode yang sama sekali tidak ada.
        $missingCode = Livewire::test(OrderTracking::class)
            ->set('code', 'LC-000000-0000')
            ->set('phone', '081234567890')
            ->call('search')
            ->assertSet('verifiedOrderId', null);

        $this->assertSame(OrderTrackingService::NOT_FOUND_MESSAGE, $wrongPhone->get('lookupError'));
        $this->assertSame(OrderTrackingService::NOT_FOUND_MESSAGE, $missingCode->get('lookupError'));
    }

    public function test_rate_limit_10_kali_per_menit_per_ip_menghitung_gagal_dan_berhasil(): void
    {
        $order = $this->createPreorderWaitingRemaining();
        $service = app(OrderTrackingService::class);

        // 5 kali berhasil + 5 kali gagal = 10 percobaan untuk IP 127.0.0.1.
        for ($i = 0; $i < 5; $i++) {
            $ok = $service->lookup($order->code, '081234567890', '127.0.0.1');
            $this->assertTrue($ok['found']);
        }
        for ($i = 0; $i < 5; $i++) {
            $fail = $service->lookup($order->code, '081111111111', '127.0.0.1');
            $this->assertFalse($fail['found']);
            $this->assertFalse($fail['rate_limited']);
        }

        // Percobaan ke-11 pada IP yang sama harus dibatasi.
        $blocked = $service->lookup($order->code, '081234567890', '127.0.0.1');
        $this->assertFalse($blocked['found']);
        $this->assertTrue($blocked['rate_limited']);

        // IP berbeda tetap boleh mencari (rate limit per IP, bukan global).
        $otherIp = $service->lookup($order->code, '081234567890', '10.0.0.2');
        $this->assertTrue($otherIp['found']);
        $this->assertFalse($otherIp['rate_limited']);
    }

    public function test_tombol_bayar_konsisten_dengan_f10_dan_semua_status_punya_timeline(): void
    {
        $service = app(OrderTrackingService::class);

        // 1. Pre-order diproduksi: tidak ada tombol bayar meski punya payment DP paid.
        $inProduction = Order::factory()->create([
            'type' => ProductType::Preorder,
            'status' => OrderStatus::Diproduksi,
            'result_photo_path' => null,
            'paid_dp_at' => now()->subDay(),
        ]);
        $inProduction->payments()->create([
            'kind' => PaymentKind::Dp,
            'amount' => 50000,
            'method' => 'manual',
            'status' => PaymentStatus::Paid,
        ]);

        $presentedProd = $service->present($inProduction->fresh(['items', 'payments']));
        $this->assertFalse($presentedProd['can_pay']);
        $this->assertNull($presentedProd['result_photo_url']);

        // 2. Tagihan pending yang sudah melewati expires_at: tombol bayar tidak tampil.
        $expiredPending = Order::factory()->create([
            'type' => ProductType::Ready,
            'status' => OrderStatus::MenungguPembayaran,
        ]);
        $expiredPending->payments()->create([
            'kind' => PaymentKind::Full,
            'amount' => 60000,
            'method' => 'manual',
            'status' => PaymentStatus::Pending,
            'expires_at' => now()->subMinute(),
        ]);

        $this->assertFalse($service->present($expiredPending->fresh(['items', 'payments']))['can_pay']);

        // 3. Pastikan foto hasil berawalan payment-proofs tidak pernah diekspos ke URL publik.
        $privateLeakAttempt = Order::factory()->create([
            'type' => ProductType::Preorder,
            'status' => OrderStatus::MenungguPelunasan,
            'result_photo_path' => 'payment-proofs/rahasia.webp',
        ]);
        $this->assertNull($service->present($privateLeakAttempt)['result_photo_url']);

        // 4. Seluruh OrderStatus punya timeline valid untuk Ready & Preorder/Custom.
        foreach ([ProductType::Ready, ProductType::Preorder, ProductType::Custom] as $type) {
            foreach (OrderStatus::cases() as $status) {
                $sample = Order::factory()->create([
                    'type' => $type,
                    'status' => $status,
                ]);
                $timeline = $service->timeline($sample);
                $this->assertNotEmpty($timeline);
            }
        }
    }
}
