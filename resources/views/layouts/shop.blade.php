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
            @php
                $wa = preg_replace('/\D/', '', (string) setting('admin_whatsapp'));
                $igUrl = setting('instagram_url', 'https://instagram.com/loopiecarry');
                $ttUrl = setting('tiktok_url', 'https://www.tiktok.com/@loopiecarry');
            @endphp
            <div>
                <h2 class="font-bold">Hubungi Kami</h2>
                @if ($wa)
                    <p class="mt-2 text-sm text-mist">WhatsApp: +{{ $wa }}</p>
                    <x-wa-button variant="on-dark" size="sm" class="mt-3">Tanya via WA</x-wa-button>
                @endif

                <div class="mt-4 flex items-center gap-2.5">
                    <a href="{{ $igUrl }}" target="_blank" rel="noopener" aria-label="Instagram" title="Instagram"
                        class="inline-flex size-11 items-center justify-center rounded-full border border-white/15 bg-burgundy-deep text-canvas transition hover:bg-white/15">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="size-5 fill-current" aria-hidden="true">
                            <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 1 0 0 12.324 6.162 6.162 0 0 0 0-12.324zM12 16a4 4 0 1 1 0-8 4 4 0 0 1 0 8zm6.406-11.845a1.44 1.44 0 1 0 0 2.881 1.44 1.44 0 0 0 0-2.881z" />
                        </svg>
                    </a>
                    <a href="{{ $ttUrl }}" target="_blank" rel="noopener" aria-label="TikTok" title="TikTok"
                        class="inline-flex size-11 items-center justify-center rounded-full border border-white/15 bg-burgundy-deep text-canvas transition hover:bg-white/15">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="size-5 fill-current" aria-hidden="true">
                            <path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z" />
                        </svg>
                    </a>
                </div>
            </div>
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
