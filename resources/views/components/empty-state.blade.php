{{-- <x-empty-state message="Keranjangmu masih kosong."><x-button href="...">Lihat Katalog</x-button></x-empty-state> --}}
@props(['message'])

<div {{ $attributes->class('flex flex-col items-center gap-4 py-12 text-center') }}>
    <img src="{{ asset('brand/loopie-mark-mono.svg') }}" alt="" width="48" height="48" class="opacity-40">
    <p class="text-muted">{{ $message }}</p>
    {{ $slot }}
</div>
