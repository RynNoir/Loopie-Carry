<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Livewire\Admin\ProductsForm;
use App\Livewire\Admin\ProductsIndex;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\ImageUploader;
use App\Services\PricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminProductTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->category = Category::factory()->create(['slug' => 'sarung-tumbler']);
        $this->actingAs(User::factory()->admin()->create());
    }

    private function form(array $data = [], ?Product $product = null)
    {
        return Livewire::test(ProductsForm::class, $product ? ['product' => $product] : [])->set($data);
    }

    private function valid(array $override = []): array
    {
        return $override + [
            'name' => 'Sarung Tumbler Jinjing',
            'category_id' => (string) $this->category->id,
            'type' => 'preorder',
            'base_price' => '55.000',
            'estimate_days_min' => '4',
            'estimate_days_max' => '7',
            'weight_gram' => '120',
        ];
    }

    private function photo(string $name = 'foto.jpg'): UploadedFile
    {
        return UploadedFile::fake()->image($name, 400, 300);
    }

    #[DataProvider('pages')]
    public function test_halaman_hanya_untuk_admin(string $path): void
    {
        $this->get($path)->assertOk();
        $this->actingAs(User::factory()->create())->get($path)->assertForbidden();
    }

    public static function pages(): array
    {
        return [['/admin/products'], ['/admin/products/create'], ['/admin/categories'], ['/admin/gallery']];
    }

    public function test_produk_preorder_dengan_3_foto_dan_2_grup_opsi_langsung_aktif(): void
    {
        $form = $this->form($this->valid());

        foreach (['a.jpg', 'b.png', 'c.jpg'] as $name) {
            $form->set('incoming', $this->photo($name))->assertHasNoErrors();
        }

        $form->assertCount('photos', 3)
            ->call('addOption')->call('addOption')->call('addValue', 1)
            ->set('options.0.name', 'Warna')
            ->set('options.0.values.0.value', 'Pink')->set('options.0.values.0.color_hex', '#e8b4b8')
            ->set('options.1.name', 'Ukuran')
            ->set('options.1.values.0.value', '500ml')
            ->set('options.1.values.1.value', '750ml')->set('options.1.values.1.extra_price', '5.000')
            ->call('publish')->assertHasNoErrors()->assertRedirect(route('admin.products.index'));

        $product = Product::active()->sole();
        $this->assertSame('sarung-tumbler-jinjing', $product->slug);
        $this->assertSame(55000, $product->base_price);
        $this->assertSame(ProductType::Preorder, $product->type);
        $this->assertCount(3, $product->images);
        $this->assertSame(['Warna', 'Ukuran'], $product->options->pluck('name')->all());
        $this->assertSame('#E8B4B8', $product->options[0]->values[0]->color_hex);

        foreach ($product->images as $image) {
            $this->assertStringEndsWith('.webp', $image->path);
            Storage::disk('public')->assertExists($image->path);
        }

        $size = $product->options[1];
        $this->assertSame(60000, app(PricingService::class)->price($product, [$size->id => $size->values[1]->id]));

        $this->get(route('admin.products.edit', $product))->assertOk()->assertSee('Sarung Tumbler Jinjing');
    }

    public function test_draf_tidak_tampil_di_toko_dan_boleh_tanpa_foto(): void
    {
        $this->form($this->valid())->call('saveDraft')->assertHasNoErrors();
        $this->assertFalse(Product::sole()->is_active);

        $this->form($this->valid())->call('publish')->assertHasErrors('photos');
    }

    public function test_validasi(): void
    {
        $this->form($this->valid(['weight_gram' => '', 'name' => ' ', 'base_price' => 'abc', 'estimate_days_max' => '2']))
            ->call('saveDraft')->assertHasErrors(['weight_gram', 'name', 'base_price', 'estimate_days_max']);

        // Ready wajib stok, estimasi boleh kosong.
        $this->form($this->valid(['type' => 'ready', 'estimate_days_min' => '', 'estimate_days_max' => '']))
            ->call('saveDraft')->assertHasErrors(['stock'])->assertHasNoErrors(['estimate_days_min', 'estimate_days_max']);

        $this->assertSame(0, Product::count());
    }

    public function test_dimensi_wajib_untuk_tas_dan_karpet(): void
    {
        $this->form($this->valid())->call('saveDraft')->assertHasNoErrors();

        foreach (['tas', 'karpet-bunga'] as $slug) {
            $id = (string) Category::factory()->create(['slug' => $slug])->id;
            $this->form($this->valid(['category_id' => $id]))
                ->call('saveDraft')->assertHasErrors(['length_cm', 'width_cm', 'height_cm']);
            $this->form($this->valid(['category_id' => $id, 'length_cm' => '24', 'width_cm' => '18', 'height_cm' => '8']))
                ->call('saveDraft')->assertHasNoErrors();
        }
    }

    public function test_opsi_kosong_atau_kembar_ditolak(): void
    {
        $this->form($this->valid())->call('addOption')->call('saveDraft')
            ->assertHasErrors(['options.0.name', 'options.0.values.0.value']);

        $this->form($this->valid())->call('addOption')->call('addValue', 0)
            ->set('options.0.name', 'Warna')->set('options.0.values.0.value', 'Pink')->set('options.0.values.1.value', 'pink')
            ->call('saveDraft')->assertHasErrors('options.0.values');
    }

    public function test_foto_bisa_diurutkan_dan_dihapus(): void
    {
        $form = $this->form($this->valid());
        $form->set('incoming', $this->photo())->set('incoming', $this->photo())->set('incoming', $this->photo());
        [$a, $b, $c] = $form->get('photos');

        $form->call('sortPhoto', $c, 0)->assertSet('photos', [$c, $a, $b])
            ->call('movePhoto', $c, 1)->assertSet('photos', [$a, $c, $b])
            ->call('movePhoto', $a, -1)->assertSet('photos', [$a, $c, $b])
            ->call('removePhoto', $c)->assertSet('photos', [$a, $b])
            ->call('publish')->assertHasNoErrors();

        $this->assertCount(2, Product::sole()->images);
    }

    public function test_file_bukan_foto_atau_terlalu_besar_ditolak(): void
    {
        $this->form()->set('incoming', UploadedFile::fake()->create('a.pdf', 100, 'application/pdf'))
            ->assertHasErrors('incoming')->assertCount('photos', 0);
        $this->form()->set('incoming', $this->photo()->size(6000))
            ->assertHasErrors('incoming')->assertCount('photos', 0);
    }

    public function test_edit_mempertahankan_id_opsi_dan_slug_serta_menghapus_foto_lama(): void
    {
        $product = Product::factory()->create(['category_id' => $this->category->id, 'slug' => 'lama', 'estimate_days_min' => 4, 'estimate_days_max' => 7])->refresh();
        Storage::disk('public')->put('products/lama.webp', 'x');
        Storage::disk('public')->put('placeholder/bersama.svg', 'x');
        $old = $product->images()->create(['path' => 'products/lama.webp', 'sort' => 1]);
        $shared = $product->images()->create(['path' => 'placeholder/bersama.svg', 'sort' => 2]);
        $option = $product->options()->create(['name' => 'Warna', 'sort' => 1]);
        $keep = $option->values()->create(['value' => 'Pink', 'sort' => 1]);
        $gone = $option->values()->create(['value' => 'Sage', 'sort' => 2]);

        $this->form(['name' => 'Nama Baru'], $product)
            ->set('incoming', $this->photo())
            ->call('removePhoto', "saved:{$old->id}")->call('removePhoto', "saved:{$shared->id}")
            ->call('removeValue', 0, 1)->set('options.0.values.0.value', 'Merah Muda')
            ->call('publish')->assertHasNoErrors();

        $product->refresh();
        $this->assertSame('Nama Baru', $product->name);
        $this->assertSame('lama', $product->slug);
        $this->assertSame('Merah Muda', $keep->refresh()->value);
        $this->assertModelMissing($gone);
        $this->assertCount(1, $product->images);
        Storage::disk('public')->assertMissing('products/lama.webp');
        Storage::disk('public')->assertExists('placeholder/bersama.svg');
    }

    public function test_tidak_bisa_mengubah_opsi_atau_foto_produk_lain(): void
    {
        $other = Product::factory()->create();
        $option = $other->options()->create(['name' => 'Warna', 'sort' => 1]);
        $image = $other->images()->create(['path' => 'products/lain.webp', 'sort' => 1]);

        $this->form($this->valid())->call('addOption')
            ->set('options.0.id', $option->id)->set('options.0.name', 'Dibajak')->set('options.0.values.0.value', 'X')
            ->set('photos', ["saved:{$image->id}"])
            ->call('saveDraft')->assertHasNoErrors();

        $this->assertSame('Warna', $option->refresh()->name);
        $this->assertSame($other->id, $option->product_id);
        $this->assertSame($other->id, $image->refresh()->product_id);
    }

    public function test_slug_kembar_diberi_angka(): void
    {
        $this->form($this->valid())->call('saveDraft');
        $this->form($this->valid())->call('saveDraft');

        $this->assertEqualsCanonicalizing(['sarung-tumbler-jinjing', 'sarung-tumbler-jinjing-2'], Product::pluck('slug')->all());
    }

    public function test_daftar_bisa_dicari_dan_difilter(): void
    {
        Product::factory()->create(['name' => 'Tas Mini', 'type' => ProductType::Ready]);
        Product::factory()->create(['name' => 'Kupluk', 'is_active' => false]);

        Livewire::test(ProductsIndex::class)->assertSee('Tas Mini')->assertSee('Kupluk')
            ->set('search', 'tas')->assertSee('Tas Mini')->assertDontSee('Kupluk')
            ->call('resetFilters')->set('status', 'draf')->assertDontSee('Tas Mini')->assertSee('Kupluk')
            ->set('type', 'ready')->assertSee('Tidak ada produk yang cocok.');
    }

    public function test_sakelar_aktif_dan_unggulan(): void
    {
        $product = Product::factory()->create(['is_active' => false]);

        Livewire::test(ProductsIndex::class)->call('toggleActive', $product->id)->call('toggleFeatured', $product->id);
        $this->assertFalse($product->refresh()->is_active, 'tanpa foto tidak boleh aktif');
        $this->assertTrue($product->is_featured);

        $product->images()->create(['path' => 'products/a.webp', 'sort' => 1]);
        Livewire::test(ProductsIndex::class)->call('toggleActive', $product->id);
        $this->assertTrue($product->refresh()->is_active);
    }

    public function test_produk_yang_pernah_dipesan_tidak_bisa_dihapus(): void
    {
        Category::query()->delete();
        $this->seed();
        $ordered = OrderItem::whereNotNull('product_id')->firstOrFail()->product;
        $free = Product::factory()->create();
        Storage::disk('public')->put('products/a.webp', 'x');
        $free->images()->create(['path' => 'products/a.webp', 'sort' => 1]);

        Livewire::test(ProductsIndex::class)->call('delete', $ordered->id)->call('delete', $free->id);

        $this->assertModelExists($ordered);
        $this->assertModelMissing($free);
        Storage::disk('public')->assertMissing('products/a.webp');
    }

    public function test_foto_besar_dikecilkan_jadi_webp_1600(): void
    {
        $path = app(ImageUploader::class)->store(UploadedFile::fake()->image('besar.jpg', 2400, 1200), 'products');
        $info = getimagesizefromstring(Storage::disk('public')->get($path));
        $this->assertSame([1600, 800, 'image/webp'], [$info[0], $info[1], $info['mime']]);

        $this->expectException(ValidationException::class);
        app(ImageUploader::class)->store(UploadedFile::fake()->createWithContent('rusak.jpg', 'bukan foto'), 'products');
    }
}
