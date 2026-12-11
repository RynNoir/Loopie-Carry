@extends('auth.layout')

@section('title', 'Lupa Kata Sandi')
@section('subtitle', 'Kami kirim tautan untuk mengatur ulang kata sandimu.')

@section('content')
    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf
        <x-input name="email" label="Email" type="email" autocomplete="username" required />
        <x-button type="submit" class="w-full">Kirim Tautan</x-button>
    </form>
    <p class="mt-6 text-center"><a href="{{ route('login') }}" class="link">Kembali ke Masuk</a></p>
@endsection
