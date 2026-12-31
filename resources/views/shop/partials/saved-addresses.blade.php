@if ($savedAddresses->isNotEmpty())
    <div class="space-y-3 border-b border-line-soft pb-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-sm font-bold text-ink">Alamat Tersimpan</p>
            <div class="flex items-center gap-3 text-xs font-bold">
                @if ($selectedAddressId !== null)
                    <button type="button" wire:click="useNewAddress" class="text-burgundy underline underline-offset-4">
                        + Pakai Alamat Baru
                    </button>
                @endif
                <a href="{{ route('account.addresses') }}" class="text-muted hover:text-burgundy underline underline-offset-4">
                    Kelola Alamat
                </a>
            </div>
        </div>

        <div class="grid gap-2.5 sm:grid-cols-2">
            @foreach ($savedAddresses as $saved)
                @php
                    $isChosen = $selectedAddressId === $saved->id;
                @endphp
                <button type="button"
                    wire:key="saved-address-{{ $saved->id }}"
                    wire:click="useSavedAddress({{ $saved->id }})"
                    @class([
                        'rounded-input border p-3.5 text-left transition',
                        'border-[1.5px] border-burgundy bg-mist' => $isChosen,
                        'border-line bg-canvas hover:border-burgundy' => ! $isChosen,
                    ])>
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-ink text-sm">{{ $saved->recipient }}</span>
                        @if ($saved->is_default)
                            <x-badge color="waiting">Utama</x-badge>
                        @endif
                    </div>
                    <p class="mt-0.5 text-xs text-muted">{{ $saved->phone }}</p>
                    <p class="mt-1 text-xs text-ink line-clamp-2">{{ $saved->address }}</p>
                    @if ($saved->destination_label)
                        <p class="mt-0.5 text-xs font-medium text-burgundy">{{ $saved->destination_label }}</p>
                    @endif
                </button>
            @endforeach
        </div>
    </div>
@endif
