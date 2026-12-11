<?php

namespace Tests\Feature;

use App\Livewire\Admin\GalleryIndex;
use App\Models\GalleryItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminGalleryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_tambah_ganti_foto_dan_hapus(): void
    {
        $product = Product::factory()->create();
        $page = Livewire::test(GalleryIndex::class)
            ->set('photo', UploadedFile::fake()->image('a.jpg'))->set('title', 'Tas Laras')->set('productId', (string) $product->id)
            ->call('save')->assertHasNoErrors();

        $item = GalleryItem::sole();
        $first = $item->path;
        $this->assertSame($product->id, $item->product_id);
        Storage::disk('public')->assertExists($first);

        // Edit judul saja: foto tetap.
        $page->call('edit', $item->id)->set('title', 'Tas Baru')->set('productId', '')->call('save')->assertHasNoErrors();
        $this->assertSame([$first, 'Tas Baru', null], [$item->refresh()->path, $item->title, $item->product_id]);

        // Ganti foto: file lama dihapus.
        $page->call('edit', $item->id)->set('photo', UploadedFile::fake()->image('b.png'))->call('save')->assertHasNoErrors();
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($item->refresh()->path);

        $page->call('delete', $item->id);
        $this->assertModelMissing($item);
        Storage::disk('public')->assertMissing($item->path);
    }

    public function test_foto_dan_judul_wajib(): void
    {
        Livewire::test(GalleryIndex::class)->call('save')->assertHasErrors('title')
            ->set('title', 'Judul')->call('save')->assertHasErrors('photo')
            ->set('photo', UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'))->assertHasErrors('photo');
        $this->assertSame(0, GalleryItem::count());
    }
}
