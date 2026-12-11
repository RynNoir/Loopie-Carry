{{-- Kerangka halaman login, daftar, dan kata sandi. --}}
@php($heading = trim($__env->yieldContent('title')))
<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.partials.head')
</head>
<body class="flex min-h-dvh flex-col items-center justify-center px-4 py-10">
    <main class="w-full max-w-md">
        <a href="{{ route('home') }}" class="mx-auto mb-8 block w-fit"><img src="{{ asset('brand/loopie-logo-stacked.svg') }}" alt="Loopie Carry, ke beranda" width="211" height="106" class="h-24 w-auto"></a>

        <div class="card p-6 sm:p-8">
            <h1 class="heading h1">{!! $heading !!}</h1>
            @hasSection('subtitle')
                <p class="mt-2 text-muted">@yield('subtitle')</p>
            @endif

            @if (session('status'))
                <p role="status" class="mt-5 rounded-input bg-ready-bg px-5 py-3 text-sm font-bold text-ready-fg">{{ session('status') }}</p>
            @endif

            <div class="mt-6">@yield('content')</div>
        </div>
    </main>
    <x-toast />
    @livewireScripts
</body>
</html>
