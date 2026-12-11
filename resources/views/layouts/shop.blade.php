{{--
    Layout toko.
    Blade   : @extends('layouts.shop') + @section('title', 'Katalog') + @section('content')
    Livewire: #[Layout('layouts::shop', ['title' => 'Katalog'])]

    Pilihan (variabel Livewire / @section Blade):
    - title         judul halaman
    - description   meta description
    - back          URL tombol kembali; header mobile menjadi "← judul"
    - hideBottomNav sembunyikan menu bawah mobile bila halaman punya bar aksi sendiri
--}}
@php
    // Isi @section('x', '...') sudah di-escape Blade; variabel belum.
    $heading = isset($title) ? e($title) : trim($__env->yieldContent('title'));
    $metaDescription = isset($description) ? e($description) : trim($__env->yieldContent('description'));
    $backUrl = isset($back) ? e($back) : trim($__env->yieldContent('back'));
    $noBottomNav = $hideBottomNav ?? $__env->hasSection('hideBottomNav');
    $isActive = fn (string $route) => request()->routeIs($route, $route.'.*')
        || ($route === 'account' && request()->routeIs('login', 'register'));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.partials.head')
    <meta name="description" content="{!! $metaDescription ?: 'Rajutan handmade yang dibuat khusus untukmu.' !!}">
</head>
<body class="flex min-h-dvh flex-col">
    <a href="#konten" class="btn btn-primary sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-70">Lewati ke konten</a>

    <header class="sticky top-0 z-30 border-b border-line bg-canvas">
        <div class="container-page flex h-16 items-center justify-between gap-4 lg:h-20">
            @if ($backUrl)
                <a href="{!! $backUrl !!}" class="icon-btn -ml-3 text-burgundy lg:hidden" aria-label="Kembali"><x-icon name="arrow_back" /></a>
                <p class="truncate font-bold text-burgundy lg:hidden">{!! $heading !!}</p>
            @endif

            <a href="{{ route('home') }}" @class(['shrink-0', 'hidden lg:block' => $backUrl])>
                <img src="{{ asset('brand/loopie-logo-horizontal.svg') }}" alt="Loopie Carry" width="295" height="64" class="h-8 w-auto lg:h-10">
            </a>

            <nav aria-label="Menu utama" class="hidden items-center gap-8 lg:flex">
                @foreach (config('shop-menu.header') as $item)
                    <a href="{{ menu_url($item['route']) }}" @if ($isActive($item['route'])) aria-current="page" @endif
                        class="py-2 font-bold text-burgundy underline-offset-8 decoration-2 hover:underline aria-[current=page]:underline">{{ $item['label'] }}</a>
                @endforeach
            </nav>

            <div class="-mr-3 flex items-center text-burgundy">
                <a href="{{ menu_url('catalog') }}" @class(['icon-btn', 'max-lg:hidden' => $backUrl]) aria-label="Cari produk"><x-icon name="search" /></a>
                <a href="{{ menu_url('cart') }}" class="icon-btn" aria-label="Keranjang">
                    <x-icon name="shopping_bag" />
                    {{-- F07 membuat resources/views/shop/cart-badge.blade.php --}}
                    @includeIf('shop.cart-badge')
                </a>
                <a href="{{ menu_url('account') }}" class="icon-btn max-lg:hidden" aria-label="Akun"><x-icon name="person" /></a>
            </div>
        </div>
    </header>

    <main id="konten" tabindex="-1" class="flex-1 outline-none">
        {{ $slot ?? '' }}
        @yield('content')
    </main>

    <footer @class(['on-dark bg-burgundy text-canvas', 'pb-[calc(4rem+env(safe-area-inset-bottom))] lg:pb-0' => ! $noBottomNav])>
        <div class="container-page grid gap-10 py-12 lg:grid-cols-[2fr_1fr_1fr]">
            <div>
                <img src="{{ asset('brand/loopie-logo-horizontal-reverse.svg') }}" alt="Loopie Carry" width="295" height="64" class="h-10 w-auto">
                <p class="mt-4 max-w-sm">Handmade, Unique, Made for You. Aksesori rajut buatan tangan untuk menemani aktivitasmu.</p>
            </div>
            <nav aria-label="Menu footer">
                <h2 class="font-bold">Navigasi</h2>
                <ul class="mt-2">
                    @foreach (config('shop-menu.footer') as $item)
                        <li><a href="{{ menu_url($item['route']) }}" class="inline-block py-2 hover:underline">{{ $item['label'] }}</a></li>
                    @endforeach
                </ul>
            </nav>
            @if ($wa = preg_replace('/\D/', '', (string) setting('admin_whatsapp')))
                <div>
                    <h2 class="font-bold">Hubungi Kami</h2>
                    <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" class="mt-2 inline-block py-2 hover:underline">WhatsApp: +{{ $wa }}</a>
                </div>
            @endif
        </div>
        <div class="border-t border-white/15">
            <p class="container-page py-5 text-sm">© {{ now()->year }} Loopie Carry. Hak Cipta Dilindungi.</p>
        </div>
    </footer>

    @unless ($noBottomNav)
        <nav aria-label="Menu bawah" class="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-white pb-[env(safe-area-inset-bottom)] lg:hidden">
            <ul class="grid grid-cols-5">
                @foreach (config('shop-menu.bottom') as $item)
                    <li>
                        <a href="{{ menu_url($item['route']) }}" @if ($isActive($item['route'])) aria-current="page" @endif
                            class="flex h-16 flex-col items-center justify-center gap-1 text-xs font-medium text-muted aria-[current=page]:font-bold aria-[current=page]:text-burgundy">
                            <x-icon :name="$item['icon']" :fill="$isActive($item['route'])" />{{ $item['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    @endunless

    {{-- Tombol "Tanya Loopie": F21 membuat resources/views/shop/loopie.blade.php --}}
    @includeIf('shop.loopie')

    <x-toast />
    @livewireScripts
    @stack('scripts')
</body>
</html>
