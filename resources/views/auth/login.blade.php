@extends('auth.layout')

@section('title', 'Masuk')
@section('subtitle', 'Senang melihatmu lagi!')

@section('content')
    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf
        <x-input name="email" label="Email" type="email" autocomplete="username" required />
        <x-input name="password" label="Kata sandi" type="password" autocomplete="current-password" required />
        <div class="flex items-center justify-between gap-4">
            <label class="flex min-h-11 cursor-pointer items-center gap-3"><input type="checkbox" name="remember" value="1" class="checkbox"> Ingat saya</label>
            <a href="{{ route('password.request') }}" class="link text-sm">Lupa kata sandi?</a>
        </div>
        <x-button type="submit" class="w-full">Masuk</x-button>
    </form>
    <p class="mt-6 text-center">Belum punya akun? <a href="{{ route('register') }}" class="link">Daftar</a></p>
@endsection
