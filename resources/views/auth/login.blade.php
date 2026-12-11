@extends('auth.layout')

@section('title', 'Masuk')

@section('content')
    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <div>
            <label for="email" class="block font-bold">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label for="password" class="block font-bold">Kata sandi</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required class="w-full border rounded px-3 py-2">
        </div>
        <label class="flex items-center gap-2"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
        <button type="submit" class="w-full border rounded px-4 py-3 font-bold">Masuk</button>
    </form>
    <p class="mt-4"><a href="{{ route('password.request') }}" class="underline">Lupa kata sandi?</a></p>
    <p class="mt-2">Belum punya akun? <a href="{{ route('register') }}" class="underline">Daftar</a></p>
@endsection
