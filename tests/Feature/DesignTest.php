<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class DesignTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        view()->share('errors', new ViewErrorBag);
    }

    public function test_halaman_toko_memakai_layout(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('loopie-logo-horizontal.svg')
            ->assertSee('Menu bawah')
            ->assertSee('livewire', false);
    }

    public function test_style_guide_terbuka(): void
    {
        $this->get('/style-guide')->assertOk()->assertSee('Menunggu Pelunasan')->assertSee('Rp55.000');
    }

    public function test_menu_admin_hanya_menampilkan_route_yang_ada(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Rania Putri']);

        $this->actingAs($admin)->get('/admin')->assertOk()
            ->assertSee('Dashboard')->assertSee('RP')->assertDontSee('Log AI');

        Route::get('/admin/log-ai-uji', fn () => view('admin.dashboard'))->middleware('web')->name('admin.ai-logs.index');
        Route::getRoutes()->refreshNameLookups();

        $this->actingAs($admin)->get('/admin')->assertSee('Log AI');
    }

    public function test_judul_tidak_bisa_disisipi_html(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        foreach (['layouts.shop', 'layouts.admin'] as $layout) {
            $html = view($layout, ['title' => '<script>x</script> & teman', 'back' => '"><b>'])->render();

            $this->assertStringNotContainsString('<script>x', $html);
            $this->assertStringNotContainsString('"><b>', $html);
            $this->assertStringContainsString('&lt;script&gt;x&lt;/script&gt; &amp; teman', $html);
        }
    }

    public function test_input_menampilkan_label_dan_error(): void
    {
        $errors = (new ViewErrorBag)->put('default', new MessageBag(['email' => 'Email wajib diisi.']));
        view()->share('errors', $errors);

        $html = Blade::render('<x-input name="email" label="Email" type="email" value="a@b.test" required wire:key="x" />');

        $this->assertStringContainsString('<label for="email"', $html);
        $this->assertStringContainsString('aria-describedby="email-error"', $html);
        $this->assertStringContainsString('value="a@b.test"', $html);
        $this->assertStringContainsString('Email wajib diisi.', $html);
    }

    public function test_input_kata_sandi_tidak_mengisi_ulang(): void
    {
        $this->assertStringNotContainsString('rahasia', Blade::render('<x-input name="password" label="Sandi" type="password" value="rahasia" />'));
    }

    public function test_ikon_kustom_dan_ikon_umum(): void
    {
        $this->assertStringContainsString('<svg', Blade::render('<x-icon name="loopie:kategori-tas" />'));
        $this->assertStringContainsString('aria-hidden="true"', Blade::render('<x-icon name="search" />'));
        $this->assertSame('', trim(Blade::render('<x-icon.loopie name="tidak-ada" />')));
    }
}
