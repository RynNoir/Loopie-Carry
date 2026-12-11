@extends('auth.layout')

@section('title', 'Atur Ulang Kata Sandi')
@section('subtitle', 'Buat kata sandi baru untuk akunmu.')

@section('content')
    <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-input name="email" label="Email" type="email" autocomplete="username" :value="$request->email" required />
        <x-input name="password" label="Kata sandi" type="password" autocomplete="new-password" hint="Minimal 8 karakter." required />
        <x-input name="password_confirmation" label="Ulangi kata sandi" type="password" autocomplete="new-password" required />
        <x-button type="submit" class="w-full">Simpan Kata Sandi</x-button>
    </form>
@endsection
