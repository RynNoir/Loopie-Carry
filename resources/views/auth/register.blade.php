@extends('auth.layout')

@section('title', 'Daftar')
@section('subtitle', 'Buat akun untuk belanja lebih mudah.')

@section('content')
    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf
        <x-input name="name" label="Nama" autocomplete="name" required />
        <x-input name="email" label="Email" type="email" autocomplete="username" required />
        <x-input name="phone" label="No. HP / WhatsApp (opsional)" type="tel" autocomplete="tel" placeholder="0812-3456-7890" />
        <x-input name="password" label="Kata sandi" type="password" autocomplete="new-password" hint="Minimal 8 karakter." required />
        <x-input name="password_confirmation" label="Ulangi kata sandi" type="password" autocomplete="new-password" required />
        <x-button type="submit" class="w-full">Daftar</x-button>
    </form>
    <p class="mt-6 text-center">Sudah punya akun? <a href="{{ route('login') }}" class="link">Masuk</a></p>
@endsection
