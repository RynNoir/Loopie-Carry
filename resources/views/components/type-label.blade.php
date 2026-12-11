{{-- Label tipe produk: <x-type-label :type="$product->type" /> --}}
@props(['type'])

<x-badge :color="$type->color()" {{ $attributes }}>{{ $type->label() }}</x-badge>
