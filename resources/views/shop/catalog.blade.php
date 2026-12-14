<section class="section bg-canvas">
    <div class="container-page">
        {{-- Header & Pencarian --}}
        <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h1 class="heading h1">Semua Produk Rajutan</h1>
                <p class="mt-2 text-sm text-muted sm:text-base">
                    Menampilkan {{ $products->total() }} produk pilihan siap pakai, pre-order, dan custom.
                </p>
            </div>

            <div class="relative w-full lg:max-w-sm">
                <label for="catalog-search" class="sr-only">Cari produk rajutan</label>
                <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-muted">
                    <x-icon name="search" :size="20" />
                </span>
                <input id="catalog-search" type="text" inputmode="search" enterkeyhint="search" wire:model.live.debounce.300ms="search"
                    placeholder="Cari produk favoritmu..."
                    class="h-12 w-full rounded-full border border-line bg-surface pl-11 pr-11 text-sm text-ink placeholder:text-muted outline-none transition focus:border-burgundy focus:ring-3 focus:ring-mist sm:text-base">
                @if ($search !== '')
                    <button type="button" wire:click="$set('search', '')" aria-label="Hapus kata kunci pencarian"
                        class="absolute right-2 top-1/2 inline-flex size-9 -translate-y-1/2 items-center justify-center rounded-full text-muted transition hover:bg-mist hover:text-burgundy">
                        <x-icon name="close" :size="18" />
                    </button>
                @endif
            </div>
        </div>

        {{-- Chip Kategori --}}
        <div class="mt-6 flex gap-2 overflow-x-auto pb-1 sm:flex-wrap sm:overflow-visible sm:pb-0" role="group" aria-label="Filter kategori produk">
            <button type="button" wire:click="selectCategory('')"
                @class(['chip', 'chip-active' => $category === ''])>
                Semua
            </button>

            @foreach ($categories as $cat)
                <button type="button" wire:click="selectCategory('{{ $cat->slug }}')" wire:key="cat-{{ $cat->id }}"
                    @class(['chip', 'chip-active' => $category === $cat->slug])>
                    @if ($cat->icon)
                        <x-icon.loopie :name="$cat->icon" size="18" />
                    @endif
                    <span>{{ $cat->name }}</span>
                </button>
            @endforeach
        </div>

        {{-- Filter Tipe & Urutkan --}}
        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter tipe produk">
                <span class="mr-1 text-sm font-bold text-muted">Tipe:</span>
                @foreach ($types as $productType)
                    @php
                        $isSelected = $activeType === $productType;
                        $pillColor = match ($productType->color()) {
                            'ready' => 'bg-ready-bg text-ready-fg',
                            'preorder' => 'bg-preorder-bg text-preorder-fg',
                            default => 'bg-mist text-burgundy',
                        };
                    @endphp
                    <button type="button" wire:click="selectType('{{ $productType->value }}')" wire:key="type-{{ $productType->value }}"
                        aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                        @class([
                            'relative inline-flex h-10 items-center gap-1.5 rounded-full px-4 text-xs font-bold transition after:absolute after:inset-x-0 after:-inset-y-0.5 sm:text-sm',
                            $pillColor,
                            'border-[1.5px] border-burgundy' => $isSelected,
                            'border border-transparent hover:border-line' => ! $isSelected,
                        ])>
                        {{ $productType->label() }}
                    </button>
                @endforeach

                @if ($hasActiveFilters)
                    <button type="button" wire:click="resetFilters"
                        class="inline-flex h-10 items-center px-3 text-xs font-bold text-burgundy underline underline-offset-4 hover:text-burgundy-deep sm:text-sm">
                        Reset Filter
                    </button>
                @endif
            </div>

            <div class="flex items-center gap-2">
                <label for="catalog-sort" class="text-sm font-bold text-muted">Urutkan:</label>
                <select id="catalog-sort" wire:model.live="sort"
                    class="h-11 rounded-full border border-line bg-surface px-4 text-sm font-bold text-ink outline-none transition focus:border-burgundy focus:ring-3 focus:ring-mist">
                    <option value="terbaru">Terbaru</option>
                    <option value="termurah">Termurah</option>
                    <option value="terlaris">Terlaris</option>
                </select>
            </div>
        </div>

        <hr class="my-6 border-line">

        {{-- Grid Produk --}}
        @if ($products->isNotEmpty())
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4 lg:gap-6" wire:loading.class="opacity-60">
                @foreach ($products as $product)
                    <x-product-card :product="$product" wire:key="product-{{ $product->id }}" />
                @endforeach
            </div>

            @if ($products->hasPages())
                <div class="mt-8">
                    {{ $products->links('shop.partials.pagination') }}
                </div>
            @endif
        @else
            <div class="card">
                <x-empty-state message="Produk yang kamu cari belum ditemukan.">
                    <x-button variant="secondary" wire:click="resetFilters">Hapus Filter</x-button>
                </x-empty-state>
            </div>
        @endif
    </div>
</section>
