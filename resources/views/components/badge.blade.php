{{-- color = hasil color() dari Enum: success, waiting, process, danger, ready, preorder, custom. --}}
@props(['color' => 'process', 'icon' => null])

@php
    $class = match ($color) {
        'success', 'ready' => 'bg-ready-bg text-ready-fg',
        'waiting', 'preorder' => 'bg-preorder-bg text-preorder-fg',
        'danger' => 'bg-danger-bg text-danger-fg',
        default => 'bg-mist text-burgundy',
    };
@endphp

<span {{ $attributes->class(['badge', $class]) }}>
    @if ($icon)
        <x-icon :name="$icon" :size="16" />
    @endif
    {{ $slot }}
</span>
