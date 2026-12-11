{{-- Ikon kustom Loopie dari resources/svg/icons: <x-icon.loopie name="kategori-tas" />. --}}
@props(['name', 'size' => 24, 'label' => null])

@php
    $file = resource_path('svg/icons/'.basename($name).'.svg');
    $inner = is_file($file) ? preg_replace('/^.*?<svg[^>]*>|<\/svg>.*$/s', '', file_get_contents($file)) : '';
@endphp

@if ($inner)
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="{{ (int) $size }}" height="{{ (int) $size }}" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
        {{ $attributes->class('shrink-0') }} @if ($label) role="img" aria-label="{{ $label }}" @else aria-hidden="true" @endif>{!! $inner !!}</svg>
@endif
