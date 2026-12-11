@extends('auth.layout')

@section('title', 'Konfirmasi Kata Sandi')

@section('content')
    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf
        <div>
            <label for="password" class="block font-bold">Kata sandi</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required class="w-full border rounded px-3 py-2">
        </div>
        <button type="submit" class="w-full border rounded px-4 py-3 font-bold">Konfirmasi</button>
    </form>
@endsection
