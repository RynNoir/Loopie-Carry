@extends('auth.layout')

@section('title', 'Konfirmasi Kata Sandi')
@section('subtitle', 'Masukkan kata sandimu untuk melanjutkan.')

@section('content')
    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
        @csrf
        <x-input name="password" label="Kata sandi" type="password" autocomplete="current-password" required />
        <x-button type="submit" class="w-full">Konfirmasi</x-button>
    </form>
@endsection
