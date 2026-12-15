@php
    $cartCount = app(\App\Services\CartService::class)->totalQty();
@endphp

<span
    x-data="{ count: {{ $cartCount }} }"
    x-on:cart-updated.window="count = Number($event.detail?.count ?? 0)"
    x-show="count > 0"
    @if ($cartCount === 0) x-cloak @endif
    x-text="count > 99 ? '99+' : count"
    aria-live="polite"
    class="absolute right-1 top-1 inline-flex min-w-4.5 h-4.5 items-center justify-center rounded-full bg-burgundy px-1 text-[10px] font-bold leading-none text-white">
    {{ $cartCount > 99 ? '99+' : $cartCount }}
</span>
