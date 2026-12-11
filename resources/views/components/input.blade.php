{{--
    <x-input name="email" label="Email" type="email" required />
    type="textarea", atau type="select" dengan <option> di dalamnya.
    Dengan Livewire, tambahkan wire:model="...".
--}}
@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'id' => null])

@php
    $id ??= str_replace(['.', '[', ']'], '-', $name);
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $error = $errors->first($key);
    $usesLivewire = $attributes->whereStartsWith('wire:model')->isNotEmpty();
    $current = $usesLivewire || $type === 'password' ? null : old($key, $value);
    $describedBy = trim(($hint ? "{$id}-hint " : '').($error ? "{$id}-error" : ''));
    $field = $attributes->except('class')->merge(array_filter([
        'id' => $id,
        'name' => $name,
        'aria-invalid' => $error ? 'true' : null,
        'aria-describedby' => $describedBy ?: null,
    ]))->class(['input', 'input-error' => $error]);
@endphp

<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="label">{{ $label }}</label>

    @if ($type === 'textarea')
        <textarea {{ $field }}>{{ $current }}</textarea>
    @elseif ($type === 'select')
        <div class="relative">
            <select {{ $field->class('appearance-none pr-12') }}>{{ $slot }}</select>
            <x-icon name="expand_more" :size="20" class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-muted" />
        </div>
    @else
        <input type="{{ $type }}" @if ($current !== null) value="{{ $current }}" @endif {{ $field }}>
    @endif

    @if ($hint)
        <p id="{{ $id }}-hint" class="mt-2 text-[13px] text-muted">{{ $hint }}</p>
    @endif
    @if ($error)
        <p id="{{ $id }}-error" role="alert" class="mt-2 text-sm text-danger-fg">{{ $error }}</p>
    @endif
</div>
