{{--
    Layout admin.
    Blade   : @extends('layouts.admin') + @section('title', 'Produk') + @section('content')
    Livewire: #[Layout('layouts::admin', ['title' => 'Produk'])]

    Angka di menu: View::share('adminBadges', ['admin.custom-requests.index' => 3]).
--}}
@php
    $heading = isset($title) ? e($title) : trim($__env->yieldContent('title'));
    $user = auth()->user();
    $initials = collect(explode(' ', $user->name))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
    $menuItems = collect(config('admin-menu'))->filter(fn ($item) => Route::has($item['route']));
    $isActive = fn (string $route) => request()->routeIs(preg_replace('/\.index$/', '.*', $route));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.partials.head')
    <meta name="robots" content="noindex">
</head>
<body x-data="{ menu: false }" x-on:keydown.escape.window="menu = false" class="min-h-dvh">
    <a href="#konten" class="btn btn-primary sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-70">Lewati ke konten</a>

    <div x-cloak x-show="menu" x-transition.opacity.duration.200ms x-on:click="menu = false" class="fixed inset-0 z-50 bg-burgundy-deep/60 lg:hidden"></div>

    <aside id="menu-admin" :data-open="menu" x-trap.noscroll="menu"
        class="on-dark invisible fixed inset-y-0 left-0 z-60 flex w-80 max-w-[85vw] -translate-x-full flex-col bg-burgundy text-canvas [transition:transform_200ms,visibility_0s_200ms] data-open:visible data-open:translate-x-0 data-open:[transition:transform_200ms] lg:visible lg:z-30 lg:translate-x-0">
        <div class="flex h-20 shrink-0 items-center justify-between gap-3 border-b border-white/10 px-6">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
                <img src="{{ asset('brand/loopie-logo-horizontal-reverse.svg') }}" alt="Loopie Carry" width="295" height="64" class="h-9 w-auto">
                <span class="text-sm font-bold text-mist">Admin</span>
            </a>
            <button type="button" autofocus x-on:click="menu = false" class="icon-btn -mr-3 lg:hidden" aria-label="Tutup menu"><x-icon name="close" /></button>
        </div>

        <nav aria-label="Menu admin" class="flex-1 overflow-y-auto p-5">
            <ul class="space-y-1">
                @foreach ($menuItems as $item)
                    <li>
                        <a href="{{ route($item['route']) }}" @if ($isActive($item['route'])) aria-current="page" @endif
                            class="flex h-12 items-center gap-3 rounded-input px-4 font-bold transition hover:bg-burgundy-deep/60 aria-[current=page]:bg-burgundy-deep">
                            <x-icon :name="$item['icon']" :fill="$isActive($item['route'])" />
                            <span class="flex-1">{{ $item['label'] }}</span>
                            @if ($count = $adminBadges[$item['route']] ?? 0)
                                <span class="badge bg-mist px-2.5 text-burgundy">{{ $count }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <form method="POST" action="{{ route('logout') }}" class="border-t border-white/10 p-5">
            @csrf
            <button type="submit" class="flex h-12 w-full items-center gap-3 rounded-input px-4 font-bold transition hover:bg-burgundy-deep/60"><x-icon name="logout" />Keluar</button>
        </form>
    </aside>

    <div class="flex min-h-dvh min-w-0 flex-col lg:pl-80">
        <header class="sticky top-0 z-30 flex h-20 items-center gap-3 border-b border-line bg-white px-4 lg:px-10">
            <button type="button" x-on:click="menu = true" class="icon-btn -ml-2 text-burgundy lg:hidden" aria-label="Buka menu" aria-controls="menu-admin" :aria-expanded="menu"><x-icon name="menu" /></button>
            <h1 class="heading h3 min-w-0 flex-1 truncate">{!! $heading ?: 'Admin' !!}</h1>
            <p class="hidden text-muted md:block">{{ now()->translatedFormat('l, j F Y') }}</p>
            <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-burgundy text-sm font-bold text-white" role="img" aria-label="{{ $user->name }}">{{ $initials }}</span>
        </header>

        <main id="konten" tabindex="-1" class="min-w-0 flex-1 p-4 outline-none lg:p-10">
            {{ $slot ?? '' }}
            @yield('content')
        </main>
    </div>

    <x-toast />
    @livewireScripts
    @stack('scripts')
</body>
</html>
