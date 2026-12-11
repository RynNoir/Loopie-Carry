<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_pelanggan_ditolak_dari_admin(): void
    {
        $this->actingAs(User::factory()->create()->fresh())->get('/admin')->assertForbidden();
    }

    public function test_admin_bisa_login_dan_membuka_panel(): void
    {
        $admin = User::factory()->admin()->create();

        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/admin');
        $this->get('/admin')->assertOk()->assertSee('Panel Admin');
    }

    public function test_pelanggan_login_ke_beranda(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/');
    }

    public function test_login_salah_memakai_pesan_indonesia(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'salah'])
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);
        $this->assertGuest();
    }

    public function test_pendaftaran_tidak_bisa_mengangkat_diri_jadi_admin(): void
    {
        $this->post('/register', [
            'name' => 'Nadia',
            'email' => 'nadia@contoh.test',
            'phone' => '081200000000',
            'password' => 'kata-sandi-1',
            'password_confirmation' => 'kata-sandi-1',
            'role' => 'admin',
        ])->assertRedirect('/');

        $user = User::firstOrFail();
        $this->assertSame('customer', $user->role);
        $this->assertSame('081200000000', $user->phone);
    }

    #[DataProvider('authPages')]
    public function test_halaman_autentikasi_terbuka(string $url): void
    {
        $this->get($url)->assertOk();
    }

    public static function authPages(): array
    {
        return [['/login'], ['/register'], ['/forgot-password'], ['/reset-password/token-uji']];
    }

    public function test_file_route_per_fitur_dimuat_otomatis(): void
    {
        $this->assertTrue(Route::has('home'));
        $this->assertTrue(Route::has('admin.dashboard'));

        // Semua URL /admin wajib memakai middleware auth + admin.
        foreach (Route::getRoutes() as $route) {
            if ($route->uri() === 'admin' || str_starts_with($route->uri(), 'admin/')) {
                $this->assertContains('auth', $route->gatherMiddleware());
                $this->assertContains('admin', $route->gatherMiddleware());
            }
        }
    }
}
