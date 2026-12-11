@extends('auth.layout')

@section('title', 'Lupa Kata Sandi')

@section('content')
    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <div>
            <label for="email" class="block font-bold">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required class="w-full border rounded px-3 py-2">
        </div>
        <button type="submit" class="w-full border rounded px-4 py-3 font-bold">Kirim Tautan</button>
    </form>
@endsection
