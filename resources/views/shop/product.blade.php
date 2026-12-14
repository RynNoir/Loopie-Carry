@extends('layouts.shop')

@section('title', $product->name)
@section('description', \Illuminate\Support\Str::limit(strip_tags((string) ($product->description ?: $product->name.' rajutan handmade Loopie Carry.')), 155))
@section('back', menu_url('catalog'))
@section('hideBottomNav', true)

@section('content')
    <section class="bg-canvas py-6 sm:py-10 lg:py-12">
        <div class="container-page">
            {{-- Breadcrumb desktop --}}
            <nav aria-label="Breadcrumb" class="mb-6 hidden items-center gap-1.5 text-sm text-muted lg:flex">
                <a href="{{ route('home') }}" class="hover:text-burgundy hover:underline">Beranda</a>
                <x-icon name="chevron_right" :size="16" />
                <a href="{{ menu_url('catalog') }}" class="hover:text-burgundy hover:underline">Katalog</a>
                @if ($product->category)
                    <x-icon name="chevron_right" :size="16" />
                    <a href="{{ Route::has('catalog') ? route('catalog', ['kategori' => $product->category->slug]) : '#' }}"
                        class="hover:text-burgundy hover:underline">
                        {{ $product->category->name }}
                    </a>
                @endif
                <x-icon name="chevron_right" :size="16" />
                <span class="truncate font-bold text-burgundy">{{ $product->name }}</span>
            </nav>

            <div class="grid gap-8 lg:grid-cols-12 lg:items-start lg:gap-12">
                {{-- Carousel Foto Produk (Kiri) --}}
                @php
                    $images = $product->images;
                    $totalImages = $images->count();
                @endphp
                <div class="lg:sticky lg:top-24 lg:col-span-6"
                    x-data="{
                        active: 0,
                        total: {{ max(1, $totalImages) }},
                        prev() { this.active = (this.active - 1 + this.total) % this.total; },
                        next() { this.active = (this.active + 1) % this.total; }
                    }">
                    <div class="relative aspect-[4/5] w-full overflow-hidden rounded-card border border-line bg-mist">
                        <x-type-label :type="$product->type" class="pointer-events-none absolute left-4 top-4 z-10" />

                        @if ($totalImages > 0)
                            @foreach ($images as $index => $image)
                                <img src="{{ $image->url() }}"
                                    alt="{{ $product->name }} - foto {{ $index + 1 }}"
                                    width="800" height="1000"
                                    x-show="active === {{ $index }}"
                                    @if ($index > 0) x-cloak loading="lazy" @else fetchpriority="high" @endif
                                    class="h-full w-full object-cover">
                            @endforeach
                        @else
                            <div class="flex h-full w-full items-center justify-center text-burgundy/60">
                                <x-icon.loopie :name="$product->category?->icon ?? 'kategori-tas'" size="56" />
                            </div>
                        @endif

                        @if ($totalImages > 1)
                            <button type="button" x-on:click="prev" aria-label="Foto sebelumnya"
                                class="absolute left-3 top-1/2 z-10 inline-flex size-11 -translate-y-1/2 items-center justify-center rounded-full border border-line bg-white/95 text-burgundy transition hover:bg-mist">
                                <x-icon name="chevron_left" :size="22" />
                            </button>
                            <button type="button" x-on:click="next" aria-label="Foto berikutnya"
                                class="absolute right-3 top-1/2 z-10 inline-flex size-11 -translate-y-1/2 items-center justify-center rounded-full border border-line bg-white/95 text-burgundy transition hover:bg-mist">
                                <x-icon name="chevron_right" :size="22" />
                            </button>
                        @endif
                    </div>

                    @if ($totalImages > 1)
                        <div class="mt-3 flex items-center justify-center gap-2" role="tablist" aria-label="Pilih foto produk">
                            @foreach ($images as $index => $image)
                                <button type="button" x-on:click="active = {{ $index }}"
                                    aria-label="Lihat foto {{ $index + 1 }}"
                                    :aria-selected="active === {{ $index }}"
                                    :class="active === {{ $index }} ? 'w-7 bg-burgundy' : 'w-2.5 bg-line hover:bg-rose'"
                                    class="h-2.5 rounded-full transition-all"></button>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Info & Pilihan Opsi (Kanan) --}}
                <div class="lg:col-span-6">
                    <livewire:shop.product-option-picker :product="$product" />
                </div>
            </div>
        </div>
    </section>
@endsection
