{{-- Kartu putih. padding="none" untuk kartu berfoto. --}}
@props(['title' => null, 'padding' => 'md'])

<div {{ $attributes->class(['card', 'p-5 lg:p-6' => $padding !== 'none', 'overflow-hidden' => $padding === 'none']) }}>
    @if ($title)
        <h2 class="heading h3 mb-4">{{ $title }}</h2>
    @endif
    {{ $slot }}
</div>
