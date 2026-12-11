{{-- Ikon Material Symbols Rounded: <x-icon name="search" />. Awalan "loopie:" memakai ikon kustom. --}}
@props(['name', 'size' => 24, 'fill' => false, 'label' => null])

@if (str_starts_with($name, 'loopie:'))
    <x-icon.loopie :name="substr($name, 7)" :size="$size" :label="$label" {{ $attributes }} />
@else
    <span {{ $attributes->class('material-symbols-rounded shrink-0 leading-none') }}
        style="font-size: {{ (int) $size }}px; font-variation-settings: 'FILL' {{ $fill ? 1 : 0 }}, 'wght' 400, 'GRAD' 0, 'opsz' {{ max(20, min(48, (int) $size)) }}"
        translate="no" @if ($label) role="img" aria-label="{{ $label }}" @else aria-hidden="true" @endif>{{ $name }}</span>
@endif
