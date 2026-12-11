<?php

namespace App\Livewire\Admin;

use App\Enums\ProductType;
use App\Models\Category;
use App\Models\Product;
use App\Services\ImageUploader;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::admin', ['title' => 'Produk'])]
class ProductsIndex extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $category = '';

    #[Url(except: '')]
    public string $type = '';

    /** "", "aktif", atau "draf" */
    #[Url(except: '')]
    public string $status = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'category', 'type', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'category', 'type', 'status');
        $this->resetPage();
    }

    public function toggleActive(int $id): void
    {
        $product = Product::findOrFail($id);

        if (! $product->is_active && ! $product->images()->exists()) {
            $this->dispatch('toast', message: 'Tambahkan foto dulu sebelum dipublikasikan.', type: 'error');

            return;
        }

        $product->update(['is_active' => ! $product->is_active]);
        $this->dispatch('toast', message: $product->is_active ? 'Produk tampil di toko.' : 'Produk disimpan sebagai draf.');
    }

    public function toggleFeatured(int $id): void
    {
        $product = Product::findOrFail($id);
        $product->update(['is_featured' => ! $product->is_featured]);
        $this->dispatch('toast', message: $product->is_featured ? 'Produk jadi unggulan.' : 'Produk bukan unggulan lagi.');
    }

    public function delete(int $id, ImageUploader $uploader): void
    {
        $product = Product::with('images')->findOrFail($id);

        // Menghapus produk ikut menghapus ulasannya, jadi yang pernah dipesan cukup dinonaktifkan.
        if ($product->orderItems()->exists()) {
            $this->dispatch('toast', message: 'Produk pernah dipesan. Nonaktifkan saja, ya.', type: 'error');

            return;
        }

        $product->delete();
        $product->images->each(fn ($image) => $uploader->delete($image->path));
        $this->dispatch('toast', message: 'Produk dihapus.');
    }

    public function render()
    {
        return view('admin.products.index', [
            'products' => Product::query()
                ->with(['category', 'images'])
                ->when($this->search !== '', fn ($query) => $query->whereLike('name', '%'.$this->search.'%'))
                ->when($this->category !== '', fn ($query) => $query->where('category_id', $this->category))
                ->when($this->type !== '', fn ($query) => $query->where('type', $this->type))
                ->when($this->status !== '', fn ($query) => $query->where('is_active', $this->status === 'aktif'))
                ->latest('id')
                ->paginate(10),
            'categories' => Category::orderBy('sort')->get(),
            'types' => ProductType::cases(),
            'filtered' => $this->search.$this->category.$this->type.$this->status !== '',
        ]);
    }
}
