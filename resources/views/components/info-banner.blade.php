@props(['icon' => 'info'])

<div {{ $attributes->class('info-banner') }}>
    <x-icon :name="$icon" :size="20" />
    <p>{{ $slot }}</p>
</div>
