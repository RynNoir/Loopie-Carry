<div class="space-y-6">
    <div class="flex flex-col gap-4 2xl:flex-row 2xl:items-end">
        <x-input name="search" label="Cari produk" type="search" placeholder="Nama produk" wire:model.live.debounce.300ms="search" class="flex-1" />
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 2xl:w-[540px]">
            <x-input name="category" label="Kategori" type="select" wire:model.live="category">
                <option value="">Semua</option>
                @foreach ($categories as $item)
                    <option value="{{ $item->id }}">{{ $item->name }}</option>
                @endforeach
            </x-input>
            <x-input name="type" label="Tipe" type="select" wire:model.live="type">
                <option value="">Semua</option>
                @foreach ($types as $item)
                    <option value="{{ $item->value }}">{{ $item->label() }}</option>
                @endforeach
            </x-input>
            <x-input name="status" label="Status" type="select" wire:model.live="status">
                <option value="">Semua</option>
                <option value="aktif">Aktif</option>
                <option value="draf">Draf</option>
            </x-input>
        </div>
        <x-button :href="route('admin.products.create')" icon="add" class="sm:max-2xl:self-start">Tambah Produk</x-button>
    </div>

    <x-card padding="none" wire:loading.class="opacity-60">
        @if ($products->isEmpty())
            <x-empty-state :message="$filtered ? 'Tidak ada produk yang cocok.' : 'Belum ada produk.'">
                @if ($filtered)
                    <x-button variant="secondary" wire:click="resetFilters">Hapus Filter</x-button>
                @else
                    <x-button :href="route('admin.products.create')">Tambah Produk</x-button>
                @endif
            </x-empty-state>
        @else
            <div class="hidden grid-cols-[minmax(0,1fr)_92px_100px_56px_92px_88px] gap-4 bg-mist px-6 py-4 text-[13px] font-bold uppercase text-burgundy xl:grid" aria-hidden="true">
                <span>Produk</span><span>Harga</span><span>Tipe</span><span>Aktif</span><span>Unggulan</span><span class="text-right">Aksi</span>
            </div>
            <ul>
                @foreach ($products as $product)
                    <li wire:key="product-{{ $product->id }}" class="grid grid-cols-2 items-center gap-x-4 gap-y-3 border-b border-line-soft p-4 last:border-0 xl:grid-cols-[minmax(0,1fr)_92px_100px_56px_92px_88px] xl:px-6">
                        <div class="col-span-2 flex min-w-0 items-center gap-4 xl:col-span-1">
                            @if ($image = $product->images->first())
                                <img src="{{ $image->url() }}" alt="" width="64" height="64" loading="lazy" class="size-16 shrink-0 rounded-input object-cover">
                            @else
                                <span class="flex size-16 shrink-0 items-center justify-center rounded-input bg-mist text-burgundy"><x-icon name="image" /></span>
                            @endif
                            <div class="min-w-0">
                                <a href="{{ route('admin.products.edit', $product) }}" class="font-bold text-burgundy hover:underline">{{ $product->name }}</a>
                                <p class="text-sm text-muted">{{ $product->category->name }}@if ($product->type === \App\Enums\ProductType::Ready) · Stok {{ $product->stock }}@endif</p>
                            </div>
                        </div>
                        <x-price :amount="$product->base_price" />
                        <div class="text-right xl:text-left"><x-type-label :type="$product->type" /></div>
                        <div class="flex items-center gap-3">
                            @include('admin.partials.switch', ['on' => $product->is_active, 'label' => "Tampilkan {$product->name} di toko", 'action' => "toggleActive({$product->id})"])
                            <span class="text-sm xl:hidden" aria-hidden="true">Aktif</span>
                        </div>
                        <div class="flex items-center justify-end gap-3 xl:justify-start">
                            @include('admin.partials.switch', ['on' => $product->is_featured, 'label' => "Jadikan {$product->name} unggulan", 'action' => "toggleFeatured({$product->id})"])
                            <span class="text-sm xl:hidden" aria-hidden="true">Unggulan</span>
                        </div>
                        <div class="col-span-2 flex justify-end xl:col-span-1">
                            <a href="{{ route('admin.products.edit', $product) }}" class="icon-btn text-burgundy" aria-label="Edit {{ $product->name }}"><x-icon name="edit" /></a>
                            <button type="button" wire:click="delete({{ $product->id }})" wire:confirm="Hapus produk {{ $product->name }}?" class="icon-btn text-danger-fg" aria-label="Hapus {{ $product->name }}"><x-icon name="delete" /></button>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>

    {{ $products->links('admin.partials.pagination') }}
</div>
