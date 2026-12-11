<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductOption;
use App\Models\Setting;
use App\Services\PricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class PricingServiceTest extends TestCase
{
    use RefreshDatabase;

    private PricingService $pricing;

    private Product $product;

    private ProductOption $size;

    private ProductOption $strap;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pricing = app(PricingService::class);
        $this->product = Product::factory()->create(['base_price' => 55000]);
        $this->size = $this->product->options()->create(['name' => 'Ukuran', 'sort' => 1]);
        $this->size->values()->createMany([['value' => '500ml', 'extra_price' => 0], ['value' => '750ml', 'extra_price' => 5000]]);
        $this->strap = $this->product->options()->create(['name' => 'Tali', 'sort' => 2]);
        $this->strap->values()->create(['value' => 'Panjang', 'extra_price' => 7000]);
    }

    private function selection(): array
    {
        return [
            $this->strap->id => $this->strap->values()->first()->id,
            $this->size->id => $this->size->values()->where('value', '750ml')->value('id'),
        ];
    }

    public function test_harga_dasar_tanpa_opsi(): void
    {
        $this->assertSame(55000, $this->pricing->price($this->product));
        $this->assertFalse($this->pricing->isComplete($this->product, []));
    }

    public function test_harga_ditambah_semua_opsi(): void
    {
        $this->assertSame(67000, $this->pricing->price($this->product, $this->selection()));
        $this->assertTrue($this->pricing->isComplete($this->product, $this->selection()));
    }

    public function test_id_opsi_berbentuk_teks_dari_form_diterima(): void
    {
        $this->assertSame(67000, $this->pricing->price($this->product, array_map('strval', $this->selection())));
    }

    public function test_opsi_sebagian_dihitung_tapi_belum_lengkap(): void
    {
        $selection = [$this->strap->id => $this->strap->values()->first()->id];

        $this->assertSame(62000, $this->pricing->price($this->product, $selection));
        $this->assertFalse($this->pricing->isComplete($this->product, $selection));
    }

    public function test_snapshot_mengikuti_urutan_grup_opsi(): void
    {
        $this->assertSame([
            ['option' => 'Ukuran', 'value' => '750ml', 'extra_price' => 5000],
            ['option' => 'Tali', 'value' => 'Panjang', 'extra_price' => 7000],
        ], $this->pricing->snapshot($this->product, $this->selection()));
    }

    public function test_grup_opsi_produk_lain_ditolak(): void
    {
        $other = Product::factory()->create()->options()->create(['name' => 'Warna']);
        $value = $other->values()->create(['value' => 'Pink']);

        $this->expectException(InvalidArgumentException::class);
        $this->pricing->price($this->product, [$other->id => $value->id]);
    }

    public function test_nilai_dari_grup_lain_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->pricing->price($this->product, [$this->size->id => $this->strap->values()->first()->id]);
    }

    public function test_dp_mengikuti_pengaturan_dan_dibulatkan_ke_atas(): void
    {
        $this->assertSame(27501, $this->pricing->downPayment(55001));

        Setting::set('dp_percent', 30);
        $this->assertSame(16500, $this->pricing->downPayment(55000));
    }
}
