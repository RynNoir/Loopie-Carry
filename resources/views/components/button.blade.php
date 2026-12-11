{{-- <x-button>, <x-button variant="secondary" href="..." icon="add" size="sm">. variant: primary, secondary, on-dark, soft, danger. --}}
@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'icon' => null, 'type' => 'button'])

@php
    $class = 'btn '.([
        'primary' => 'btn-primary',
        'secondary' => 'btn-secondary',
        'on-dark' => 'btn-on-dark',
        'soft' => 'btn-soft',
        'danger' => 'btn-danger',
    ][$variant] ?? 'btn-primary').($size === 'sm' ? ' btn-sm' : '');
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($class) }}>
        @if ($icon)
            <x-icon :name="$icon" :size="20" />
        @endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class($class) }}>
        @if ($icon)
            <x-icon :name="$icon" :size="20" />
        @endif
        {{ $slot }}
    </button>
@endif
