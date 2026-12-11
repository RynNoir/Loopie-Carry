@extends('auth.layout')

@section('title', 'Daftar')

@section('content')
    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf
        <div>
            <label for="name" class="block font-bold">Nama</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label for="email" class="block font-bold">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label for="phone" class="block font-bold">No. HP / WhatsApp</label>
            <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label for="password" class="block font-bold">Kata sandi</label>
            <input id="password" name="password" type="password" autocomplete="new-password" required class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label for="password_confirmation" class="block font-bold">Ulangi kata sandi</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required class="w-full border rounded px-3 py-2">
        </div>
        <button type="submit" class="w-full border rounded px-4 py-3 font-bold">Daftar</button>
    </form>
    <p class="mt-4">Sudah punya akun? <a href="{{ route('login') }}" class="underline">Masuk</a></p>
@endsection
