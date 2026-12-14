{{-- Tombol WhatsApp otomatis: <x-wa-button product="Sarung Tumbler" :options="['Pink', '750ml']" /> --}}
@props([
    'product' => null,
    'options' => [],
    'message' => null,
    'variant' => 'secondary',
    'size' => 'md',
    'icon' => null,
])

@php
    $phone = preg_replace('/\D/', '', (string) setting('admin_whatsapp', ''));

    if ($message !== null) {
        $text = $message;
    } elseif ($product) {
        $optionList = collect($options)->filter()->values()->all();
        $optionText = $optionList !== [] ? ' ('.implode(' · ', $optionList).')' : '';
        $text = "Halo Loopie Carry, saya mau tanya {$product}{$optionText}.";
    } else {
        $text = 'Halo Loopie Carry, saya mau tanya tentang produk rajutan.';
    }

    $href = $phone !== '' ? 'https://wa.me/'.$phone.'?text='.rawurlencode($text) : '#';
@endphp

<x-button :variant="$variant" :size="$size" :href="$href" :icon="$icon"
    target="{{ $href !== '#' ? '_blank' : null }}"
    rel="{{ $href !== '#' ? 'noopener' : null }}"
    {{ $attributes }}>
    {{ $slot->isNotEmpty() ? $slot : 'Tanya via WA' }}
</x-button>
