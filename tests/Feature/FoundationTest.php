<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\ProductType;
use App\Exceptions\InvalidStatusTransition;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_rupiah(): void
    {
        $this->assertSame('Rp35.000', rupiah(35000));
        $this->assertSame('-Rp1.500', rupiah(-1500));
        $this->assertSame('Rp0', rupiah(0));
    }

    public function test_setting_memakai_default_lalu_nilai_tersimpan(): void
    {
        $this->assertSame(50, setting('dp_percent', 50));

        Setting::set('dp_percent', 40);
        $this->assertSame(40, setting('dp_percent', 50));

        Setting::set('bank_accounts', [['bank' => 'BCA']]);
        $this->assertSame([['bank' => 'BCA']], setting('bank_accounts'));
    }

    public function test_alur_status_preorder_sampai_selesai(): void
    {
        $order = Order::factory()->create();

        foreach (['dp_dibayar', 'diproduksi', 'foto_hasil_dikirim', 'menunggu_pelunasan', 'lunas', 'dikemas', 'dikirim', 'selesai'] as $status) {
            $order->transitionTo(OrderStatus::from($status));
        }

        $this->assertSame(OrderStatus::Selesai, $order->fresh()->status);
        $this->assertTrue($order->status->isFinal());
    }

    #[DataProvider('invalidTransitions')]
    public function test_transisi_tidak_valid_ditolak(OrderStatus $from, OrderStatus $to): void
    {
        $order = Order::factory()->create(['status' => $from]);

        try {
            $order->transitionTo($to);
            $this->fail('Transisi seharusnya ditolak.');
        } catch (InvalidStatusTransition) {
            $this->assertSame($from, $order->fresh()->status);
        }
    }

    public static function invalidTransitions(): array
    {
        return [
            'lompat produksi' => [OrderStatus::MenungguDp, OrderStatus::Diproduksi],
            'mundur' => [OrderStatus::Dikirim, OrderStatus::Dikemas],
            'sudah selesai' => [OrderStatus::Selesai, OrderStatus::Dibatalkan],
            'pelunasan tidak kedaluwarsa' => [OrderStatus::MenungguPelunasan, OrderStatus::Kedaluwarsa],
        ];
    }

    public function test_status_awal_sesuai_tipe(): void
    {
        $this->assertSame(OrderStatus::MenungguPembayaran, OrderStatus::initialFor(ProductType::Ready));
        $this->assertSame(OrderStatus::MenungguDp, OrderStatus::initialFor(ProductType::Custom));
    }

    public function test_seeder_mengisi_data_contoh(): void
    {
        Storage::fake('public');
        config(['loopie.admin' => ['email' => 'Admin@contoh.test', 'password' => 'rahasia-uji']]);

        $this->seed();

        $this->assertSame(6, Category::count());
        $this->assertTrue(Category::withCount('products')->get()->every(fn ($c) => $c->products_count >= 2));
        $this->assertSame(50, setting('dp_percent'));
        Storage::disk('public')->assertExists(Product::first()->images->first()->path);

        // Semua status pesanan punya contoh.
        foreach (OrderStatus::cases() as $status) {
            $this->assertTrue(Order::where('status', $status)->exists(), "Belum ada contoh {$status->value}");
        }

        foreach (Order::with('items', 'payments')->get() as $order) {
            $this->assertSame($order->subtotal, $order->items->sum('line_total'));
            $this->assertSame($order->total, $order->subtotal + $order->shipping_cost);

            if ($order->type->usesDownPayment()) {
                $this->assertSame($order->total, $order->dp_amount + $order->remaining_amount);
            }

            if ($order->status === OrderStatus::Selesai) {
                $this->assertSame($order->total, $order->payments->sum('amount'));
            }
        }

        $admin = User::where('email', 'admin@contoh.test')->firstOrFail();
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue(Hash::check('rahasia-uji', $admin->password));
    }

    public function test_seeder_produksi_tanpa_data_contoh(): void
    {
        config(['loopie.admin' => ['email' => null, 'password' => null]]);
        $this->app['env'] = 'production';

        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        $this->assertSame(6, Category::count());
        $this->assertSame(0, Product::count());
        $this->assertSame(0, User::count());
    }
}
