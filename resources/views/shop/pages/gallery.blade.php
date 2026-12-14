@extends('layouts.shop')

@section('title', 'Galeri Karya')
@section('description', 'Kumpulan hasil karya rajutan handmade dan pesanan custom dari pelanggan Loopie Carry.')
@section('back', route('home'))

@section('content')
    <section class="bg-mist py-10 lg:py-14">
        <div class="container-page flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="overline-text">Dibuat dengan Sepenuh Hati</p>
                <h1 class="heading h1 mt-2">Galeri Karya Loopie Carry</h1>
                <p class="mt-3 max-w-xl text-muted">
                    Intip berbagai rajutan yang pernah kami buat khusus untuk pelanggan—mulai dari sarung tumbler, tas rajut, hingga karpet bunga.
                </p>
            </div>

            <x-button :href="menu_url('custom')" class="shrink-0">Ajukan Pesanan Custom</x-button>
        </div>
    </section>

    <section class="section bg-canvas">
        <div class="container-page">
            @if ($items->isNotEmpty())
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 lg:gap-6">
                    @foreach ($items as $item)
                        <figure class="card group overflow-hidden">
                            <div class="aspect-[16/10] w-full overflow-hidden bg-mist">
                                <img src="{{ $item->url() }}" alt="{{ $item->title }}" width="800" height="500" loading="lazy"
                                    class="h-full w-full object-cover transition duration-250 group-hover:scale-[1.03]">
                            </div>
                            <figcaption class="flex items-center justify-between gap-3 p-4">
                                <p class="text-sm font-bold text-ink sm:text-base">{{ $item->title }}</p>
                                @if ($item->product && $item->product->is_active)
                                    <a href="{{ route('product.show', $item->product->slug) }}"
                                        class="link shrink-0 text-xs sm:text-sm">Lihat Produk</a>
                                @endif
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            @else
                <div class="card">
                    <x-empty-state message="Galeri karya rajutan akan segera kami unggah.">
                        <x-button :href="menu_url('catalog')">Lihat Katalog</x-button>
                    </x-empty-state>
                </div>
            @endif
        </div>
    </section>
@endsection
