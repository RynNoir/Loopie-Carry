{{-- Sakelar: @include('admin.partials.switch', ['on' => true, 'label' => 'Aktif', 'action' => 'toggleActive(1)']) --}}
<button type="button" role="switch" aria-checked="{{ $on ? 'true' : 'false' }}" aria-label="{{ $label }}" wire:click="{{ $action }}" wire:loading.attr="disabled"
    class="inline-flex h-11 items-center">
    <span class="flex h-7 w-12 items-center rounded-full border p-0.5 transition {{ $on ? 'justify-end border-burgundy bg-burgundy' : 'border-muted bg-white' }}">
        <span class="size-5 rounded-full {{ $on ? 'bg-white' : 'bg-muted' }}"></span>
    </span>
</button>
