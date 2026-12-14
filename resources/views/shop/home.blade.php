@extends('layouts.shop')

@section('title', 'Beranda')
@section('description', 'Loopie Carry — Rajutan handmade, unique, made for you. Belanja produk ready stock, pre-order, atau pesan rajutan custom sesuai keinginanmu.')

@php
    $catalogUrl = menu_url('catalog');
    $customUrl = menu_url('custom');
    $galleryUrl = menu_url('gallery');

    $advantages = [
        [
            'icon' => 'auto_awesome',
            'title' => 'Handmade',
            'desc' => 'Dirajut tangan satu per satu dengan benang pilihan yang rapi dan nyaman dipakai.',
        ],
        [
            'icon' => 'loopie:pesan-custom',
            'title' => 'Bisa Custom',
            'desc' => 'Bebas pilih warna, ukuran, dan model sesuai inspirasi dan kebutuhanmu.',
        ],
        [
            'icon' => 'payments',
            'title' => "Bayar DP {$dpPercent}%",
            'desc' => "Pesanan pre-order dan custom cukup bayar DP {$dpPercent}% dulu, pelunasan setelah foto hasil jadi.",
        ],
        [
            'icon' => 'local_shipping',
            'title' => 'Kirim ke Seluruh Indonesia',
            'desc' => 'Ongkir dihitung otomatis sesuai alamat tujuan dengan pilihan kurir tepercaya.',
        ],
    ];
@endphp

@section('content')
    {{-- 1. Hero --}}
    <section class="bg-mist py-8 sm:py-12 lg:py-16">
        <div class="container-page grid items-center gap-8 lg:grid-cols-12 lg:gap-12">
            <div class="lg:col-span-6">
                <p class="inline-flex items-center gap-2 rounded-full border border-line bg-white px-3.5 py-1.5 text-xs font-bold text-burgundy">
                    <x-icon name="check_circle" :size="16" />
                    100% Rajutan Tangan Indonesia
                </p>

                <h1 class="heading display mt-4">Rajutan Handmade, Dibuat Khusus Untukmu.</h1>

                <p class="mt-4 max-w-lg text-muted">
                    Temukan aksesori rajut unik yang dibuat dengan penuh cinta. Pilih produk siap kirim, pre-order, atau ajukan desain custom.
                </p>

                <div class="mt-6 flex flex-wrap gap-3">
                    <x-button :href="$catalogUrl">Belanja Sekarang</x-button>
                    <x-button variant="secondary" :href="$customUrl">Buat Pesanan Custom</x-button>
                </div>
            </div>

            <div class="lg:col-span-6">
                <div class="aspect-[4/3] overflow-hidden rounded-card border border-line bg-surface lg:aspect-[5/4]">
                    @if ($heroImage)
                        <img src="{{ $heroImage }}" alt="Koleksi rajutan handmade Loopie Carry" width="800" height="640" fetchpriority="high"
                            class="h-full w-full object-cover">
                    @else
                        <div class="flex h-full w-full flex-col items-center justify-center gap-3 bg-canvas p-8 text-center">
                            <img src="{{ asset('brand/loopie-mark.svg') }}" alt="Simbol Loopie Carry" width="72" height="72" class="size-16">
                            <p class="text-sm font-bold text-burgundy">Handmade, Unique, Made for You.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Temukan Favoritmu (Kategori) --}}
    <section class="section bg-canvas">
        <div class="container-page">
            <div class="flex items-end justify-between gap-4">
                <h2 class="heading h2">Temukan Favoritmu</h2>
                <a href="{{ $catalogUrl }}" class="link shrink-0 text-sm">Lihat Semua</a>
            </div>

            @if ($categories->isNotEmpty())
                <ul class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6 lg:gap-4">
                    @foreach ($categories as $category)
                        @php
                            $categoryUrl = Route::has('catalog') ? route('catalog', ['kategori' => $category->slug]) : '#';
                            $categoryImage = $categoryImages->get($category->id);
                        @endphp
                        <li>
                            <a href="{{ $categoryUrl }}" class="card group flex h-full flex-col items-center p-3 text-center transition hover:border-burgundy">
                                <div class="flex aspect-square w-full items-center justify-center overflow-hidden rounded-input bg-mist">
                                    @if ($categoryImage)
                                        <img src="{{ $categoryImage }}" alt="{{ $category->name }}" width="400" height="400" loading="lazy"
                                            class="h-full w-full object-cover transition duration-250 group-hover:scale-[1.03]">
                                    @else
                                        <x-icon.loopie :name="$category->icon" size="36" class="text-burgundy" />
                                    @endif
                                </div>
                                <span class="mt-3 flex items-center justify-center gap-1.5 text-sm font-bold text-ink group-hover:text-burgundy">
                                    <x-icon.loopie :name="$category->icon" size="16" class="shrink-0 text-burgundy" />
                                    <span>{{ $category->name }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="card mt-6">
                    <x-empty-state message="Kategori produk akan segera hadir." />
                </div>
            @endif
        </div>
    </section>

    {{-- 3. Produk Favorit --}}
    <section class="section bg-burgundy">
        <div class="container-page">
            <div class="on-dark flex items-end justify-between gap-4">
                <div>
                    <h2 class="heading h2">Produk Favorit</h2>
                    <p class="mt-1 text-sm text-mist">Pilihan rajutan paling diminati untuk menemani aktivitasmu.</p>
                </div>
                <a href="{{ $catalogUrl }}" class="shrink-0 text-sm font-bold text-canvas underline underline-offset-4 hover:text-white">
                    Semua Produk
                </a>
            </div>

            @if ($featuredProducts->isNotEmpty())
                <div class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4 lg:gap-6">
                    @foreach ($featuredProducts as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
            @else
                <div class="card mt-8">
                    <x-empty-state message="Produk favorit belum tersedia saat ini.">
                        <x-button :href="$catalogUrl">Lihat Katalog</x-button>
                    </x-empty-state>
                </div>
            @endif
        </div>
    </section>

    {{-- 4. Banner Pesan Custom --}}
    <section class="section on-dark bg-burgundy-deep">
        <div class="container-page grid items-center gap-8 lg:grid-cols-12 lg:gap-12">
            <div class="lg:col-span-6">
                <div class="aspect-[16/10] overflow-hidden rounded-card border border-white/15 bg-burgundy">
                    @if ($customImage)
                        <img src="{{ $customImage }}" alt="Contoh karya rajutan custom Loopie Carry" width="800" height="500" loading="lazy"
                            class="h-full w-full object-cover">
                    @else
                        <div class="flex h-full w-full items-center justify-center text-mist">
                            <x-icon.loopie name="pesan-custom" size="48" />
                        </div>
                    @endif
                </div>
            </div>

            <div class="lg:col-span-6">
                <p class="inline-flex items-center gap-1.5 rounded-full bg-burgundy px-3.5 py-1 text-xs font-bold text-mist">
                    <x-icon.loopie name="pesan-custom" size="16" />
                    Made for You
                </p>

                <h2 class="heading h2 mt-4">Punya Desain Impian?</h2>

                <p class="mt-3 max-w-md text-mist">
                    Yuk, wujudkan aksesori rajut sesuai warna, ukuran, dan model favoritmu. Kirim referensi dan tim kami siap merajutnya khusus untukmu.
                </p>

                <div class="mt-6">
                    <x-button variant="on-dark" :href="$customUrl">Ajukan Pesanan Custom</x-button>
                </div>
            </div>
        </div>
    </section>

    {{-- 5. Keunggulan --}}
    <section class="section bg-mist">
        <div class="container-page">
            <h2 class="heading h2 text-center">Kenapa Loopie Carry?</h2>

            <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($advantages as $item)
                    <div class="card p-5 lg:p-6">
                        <div class="inline-flex size-11 items-center justify-center rounded-full bg-mist text-burgundy">
                            <x-icon :name="$item['icon']" :size="22" />
                        </div>
                        <h3 class="heading h3 mt-4">{{ $item['title'] }}</h3>
                        <p class="mt-2 text-sm text-muted">{{ $item['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 6. Galeri Karya (disembunyikan bila kosong) --}}
    @if ($galleryItems->isNotEmpty())
        <section class="section bg-canvas">
            <div class="container-page">
                <div class="flex items-end justify-between gap-4">
                    <h2 class="heading h2">Dibuat dengan Sepenuh Hati</h2>
                    <a href="{{ $galleryUrl }}" class="link shrink-0 text-sm">Lihat Galeri</a>
                </div>

                <div class="mt-6 flex snap-x snap-mandatory gap-4 overflow-x-auto pb-2 lg:grid lg:grid-cols-4 lg:overflow-visible lg:pb-0">
                    @foreach ($galleryItems as $item)
                        <figure class="card w-[78%] shrink-0 snap-start overflow-hidden sm:w-[46%] lg:w-auto">
                            <div class="aspect-[16/10] w-full overflow-hidden bg-mist">
                                <img src="{{ $item->url() }}" alt="{{ $item->title }}" width="640" height="400" loading="lazy"
                                    class="h-full w-full object-cover">
                            </div>
                            <figcaption class="p-3.5 text-sm font-bold text-ink">{{ $item->title }}</figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 7. Testimoni --}}
    <section class="section bg-mist">
        <div class="container-page">
            <h2 class="heading h2">Kata Mereka</h2>

            <div class="mt-6 grid gap-4 md:grid-cols-3 lg:gap-6">
                @foreach ($testimonials as $testimonial)
                    <blockquote class="card flex flex-col justify-between p-5 lg:p-6">
                        <div>
                            <div class="flex gap-0.5 text-burgundy" aria-label="Rating 5 dari 5 bintang">
                                @for ($i = 0; $i < 5; $i++)
                                    <x-icon name="star" :size="18" fill />
                                @endfor
                            </div>
                            <p class="mt-3 text-ink">“{{ $testimonial['quote'] }}”</p>
                        </div>
                        <footer class="mt-4 text-sm font-medium text-muted">
                            {{ $testimonial['author'] }} · {{ $testimonial['city'] }}
                        </footer>
                    </blockquote>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 8. CTA Penutup --}}
    <section class="section bg-canvas">
        <div class="container-page">
            <div class="card p-8 text-center lg:p-12">
                <p class="overline-text">Handmade, Unique, Made for You.</p>
                <h2 class="heading h2 mt-2">Siap Punya Rajutan Favoritmu?</h2>
                <p class="mx-auto mt-3 max-w-lg text-muted">
                    Jelajahi koleksi ready stock dan pre-order kami, atau konsultasikan desain custom impianmu sekarang.
                </p>
                <div class="mt-6">
                    <x-button :href="$catalogUrl">Belanja Sekarang</x-button>
                </div>
            </div>
        </div>
    </section>
@endsection
