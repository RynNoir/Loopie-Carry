<?php

namespace Tests\Feature;

use App\Livewire\Admin\CategoriesIndex;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminCategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_tambah_dan_edit_kategori(): void
    {
        $page = Livewire::test(CategoriesIndex::class)
            ->set('name', 'Dompet & Pouch')->set('icon', 'kategori-tas')->call('save')->assertHasNoErrors();
        $category = Category::sole();
        $this->assertSame('dompet-pouch', $category->slug);

        $page->call('edit', $category->id)->assertSet('name', 'Dompet & Pouch')
            ->set('name', 'Dompet')->call('save')->assertHasNoErrors()->assertSet('editingId', null);
        $this->assertSame('Dompet', $category->refresh()->name);
        $this->assertSame('dompet-pouch', $category->slug, 'slug tetap');
    }

    public function test_nama_kembar_dan_ikon_asing_ditolak(): void
    {
        Category::factory()->create(['name' => 'Tas']);
        Livewire::test(CategoriesIndex::class)->set('name', 'Tas')->set('icon', '../../.env')
            ->call('save')->assertHasErrors(['name', 'icon']);
    }

    public function test_kategori_berisi_produk_tidak_bisa_dihapus(): void
    {
        $used = Product::factory()->create()->category;
        $empty = Category::factory()->create();

        Livewire::test(CategoriesIndex::class)->call('delete', $used->id)->call('delete', $empty->id);

        $this->assertModelExists($used);
        $this->assertModelMissing($empty);
    }

    public function test_urutan_bisa_diubah(): void
    {
        [$a, $b] = [Category::factory()->create(['sort' => 1]), Category::factory()->create(['sort' => 2])];

        Livewire::test(CategoriesIndex::class)->call('move', $b->id, -1)->call('move', $b->id, -1);

        $this->assertSame([$b->id, $a->id], Category::orderBy('sort')->pluck('id')->all());
    }
}
