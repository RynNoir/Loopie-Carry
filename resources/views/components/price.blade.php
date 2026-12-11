{{-- <x-price :amount="55000" />; "large" untuk harga besar, "on-dark" untuk latar gelap. --}}
@props(['amount', 'large' => false, 'onDark' => false])

<span {{ $attributes->class(['font-bold', $onDark ? 'text-white' : 'text-burgundy', 'font-display text-2xl lg:text-[32px] leading-tight' => $large]) }}>{{ rupiah($amount) }}</span>
