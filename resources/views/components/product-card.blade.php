{{-- Kartu produk (Design Guideline §7.2): <x-product-card :product="$product" /> --}}
@props(['product'])

@php
    $productUrl = match (true) {
        Route::has('product.show') => route('product.show', $product->slug),
        Route::has('products.show') => route('products.show', $product->slug),
        default => '#',
    };
    $imageUrl = $product->images->first()?->url();
@endphp

<article {{ $attributes->class('card group flex h-full flex-col overflow-hidden text-ink') }}>
    <div class="relative aspect-square w-full overflow-hidden bg-mist">
        <a href="{{ $productUrl }}" class="block h-full w-full focus-visible:outline-burgundy" aria-label="Lihat {{ $product->name }}">
            @if ($imageUrl)
                <img src="{{ $imageUrl }}" alt="{{ $product->name }}" width="800" height="800" loading="lazy"
                    class="h-full w-full object-cover transition duration-250 group-hover:scale-[1.03]">
            @else
                <div class="flex h-full w-full items-center justify-center text-burgundy/60">
                    <x-icon.loopie :name="$product->category?->icon ?? 'kategori-tas'" size="40" />
                </div>
            @endif
        </a>

        <x-type-label :type="$product->type" class="pointer-events-none absolute left-3 top-3" />

        <button type="button" disabled aria-label="Wishlist tersedia di Tahap 2"
            title="Wishlist segera hadir"
            class="absolute right-3 top-3 inline-flex size-9 items-center justify-center rounded-full border border-line bg-white/95 text-burgundy/75">
            <x-icon name="favorite" :size="18" />
        </button>
    </div>

    <div class="flex flex-1 flex-col p-3.5 sm:p-4">
        <h3 class="line-clamp-2 text-sm font-bold leading-snug text-ink sm:text-[15px]">
            <a href="{{ $productUrl }}" class="hover:text-burgundy focus-visible:outline-burgundy">
                {{ $product->name }}
            </a>
        </h3>

        <div class="mt-auto pt-2.5">
            <x-price :amount="$product->base_price" class="block text-base sm:text-lg" />
            <x-button :href="$productUrl" size="sm" class="mt-3 w-full focus-visible:outline-burgundy">
                Lihat Produk
            </x-button>
        </div>
    </div>
</article>
