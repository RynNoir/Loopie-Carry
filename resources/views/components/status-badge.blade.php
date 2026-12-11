{{-- Badge status dari Enum mana pun: <x-status-badge :status="$payment->status" /> --}}
@props(['status'])

<x-badge :color="$status->color()" {{ $attributes }}>{{ $status->label() }}</x-badge>
