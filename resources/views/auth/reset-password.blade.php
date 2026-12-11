@extends('auth.layout')

@section('title', 'Atur Ulang Kata Sandi')

@section('content')
    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <div>
            <label for="email" class="block font-bold">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $request->email) }}" autocomplete="username" required class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label for="password" class="block font-bold">Kata sandi</label>
            <input id="password" name="password" type="password" autocomplete="new-password" required class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label for="password_confirmation" class="block font-bold">Ulangi kata sandi</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required class="w-full border rounded px-3 py-2">
        </div>
        <button type="submit" class="w-full border rounded px-4 py-3 font-bold">Simpan Kata Sandi</button>
    </form>
@endsection
