{{-- Isi sementara; diganti di F14. --}}
@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    <x-card title="Panel Admin">
        <p>Halo, Kak {{ auth()->user()->name }} 👋 Menu di samping akan bertambah seiring fitur selesai.</p>
    </x-card>
@endsection
