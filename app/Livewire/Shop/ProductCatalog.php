<?php

namespace App\Livewire\Shop;

use App\Enums\ProductType;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::shop', [
    'title' => 'Katalog',
    'description' => 'Jelajahi koleksi lengkap rajutan handmade Loopie Carry: produk ready stock, pre-order, dan custom.',
])]
class ProductCatalog extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'kategori', except: '')]
    public string $category = '';

    #[Url(as: 'tipe', except: '')]
    public string $type = '';

    #[Url(as: 'urutkan', except: 'terbaru')]
    public string $sort = 'terbaru';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'category', 'type', 'sort'], true)) {
            $this->resetPage();
        }
    }

    public function selectCategory(string $slug): void
    {
        $this->category = $slug;
        $this->resetPage();
    }

    public function selectType(string $type): void
    {
        $this->type = $this->type === $type ? '' : $type;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'category', 'type', 'sort');
        $this->resetPage();
    }

    public function render(): View
    {
        $searchTerm = trim($this->search);
        $activeType = ProductType::tryFrom($this->type);

        $query = Product::active()
            ->with(['images', 'category'])
            ->when($searchTerm !== '', function ($q) use ($searchTerm): void {
                $like = '%'.$searchTerm.'%';
                $q->where(function ($sub) use ($like): void {
                    $sub->where('name', 'like', $like)
                        ->orWhere('description', 'like', $like);
                });
            })
            ->when($this->category !== '', function ($q): void {
                $q->whereHas('category', fn ($cat) => $cat->where('slug', $this->category));
            })
            ->when($activeType !== null, fn ($q) => $q->where('type', $activeType->value));

        match ($this->sort) {
            'termurah' => $query->orderBy('base_price')->orderByDesc('id'),
            'terlaris' => $query->withSum('orderItems', 'qty')
                ->orderByRaw('COALESCE(order_items_sum_qty, 0) DESC')
                ->orderByDesc('is_featured')
                ->orderByDesc('id'),
            default => $query->orderByDesc('id'),
        };

        return view('shop.catalog', [
            'products' => $query->paginate(12),
            'categories' => Category::query()->orderBy('sort')->get(),
            'types' => ProductType::cases(),
            'activeType' => $activeType,
            'hasActiveFilters' => $searchTerm !== '' || $this->category !== '' || $activeType !== null || $this->sort !== 'terbaru',
        ]);
    }
}
