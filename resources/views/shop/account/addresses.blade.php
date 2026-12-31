<section class="bg-canvas py-6 sm:py-10 lg:py-12">
    <div class="container-page max-w-4xl space-y-6">
        @include('shop.account.partials.nav')

        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="heading h2">Buku Alamat</h2>
            @unless ($showForm)
                <x-button size="sm" icon="add" wire:click="startCreate">Tambah Alamat</x-button>
            @endunless
        </div>

        @if ($showForm)
            <form wire:submit="save" class="card p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="heading h3">{{ $editingId ? 'Ubah Alamat' : 'Tambah Alamat Baru' }}</h3>
                    <button type="button" wire:click="cancelForm" class="text-sm font-bold text-muted hover:text-burgundy">
                        Batal
                    </button>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-input name="recipient" label="Nama Penerima" wire:model="recipient" required />
                    <x-input name="phone" label="Nomor HP / WhatsApp" type="tel" wire:model="phone" required />
                </div>

                <div>
                    <label for="accountDestinationSearch" class="label">Kecamatan / Kota Tujuan</label>

                    @if ($destinationId !== '')
                        <div class="flex items-start justify-between gap-3 rounded-input border-[1.5px] border-burgundy bg-mist px-4 py-3">
                            <div class="min-w-0">
                                <p class="text-xs font-bold uppercase tracking-wider text-burgundy">Tujuan Terpilih</p>
                                <p class="mt-0.5 text-sm font-bold text-ink">{{ $destinationLabel }}</p>
                            </div>
                            <button type="button" wire:click="clearDestination"
                                class="shrink-0 text-sm font-bold text-burgundy underline underline-offset-4">
                                Ubah
                            </button>
                        </div>
                    @else
                        <input id="accountDestinationSearch"
                            type="text"
                            wire:model.live.debounce.350ms="destinationSearch"
                            placeholder="Ketik kecamatan atau kota (min. 2 huruf)"
                            autocomplete="off"
                            @class(['input', 'input-error' => $errors->has('destinationId')]) />

                        @if ($destinationSearched)
                            <div class="mt-2 max-h-60 overflow-y-auto rounded-input border border-line bg-white shadow-[var(--shadow-float)]">
                                @forelse ($destinationResults as $index => $dest)
                                    <button type="button"
                                        wire:key="addr-dest-{{ $dest['id'] }}-{{ $index }}"
                                        wire:click="selectDestination({{ $index }})"
                                        class="flex min-h-11 w-full items-center justify-between gap-3 border-b border-line-soft px-4 py-3 text-left text-sm text-ink last:border-b-0 hover:bg-mist">
                                        <span class="font-medium">{{ $dest['label'] }}</span>
                                        <span class="shrink-0 text-xs font-bold text-burgundy">Pilih</span>
                                    </button>
                                @empty
                                    <p class="px-4 py-3 text-sm text-muted">Kecamatan/kota tidak ditemukan.</p>
                                @endforelse
                            </div>
                        @endif
                    @endif

                    @error('destinationId')
                        <p role="alert" class="mt-2 text-sm text-danger-fg">{{ $message }}</p>
                    @enderror
                </div>

                <x-input name="address" label="Alamat Lengkap" type="textarea" wire:model="address"
                    placeholder="Nama jalan, nomor rumah, RT/RW, patokan" required />

                <div class="grid gap-4 sm:grid-cols-2 sm:items-end">
                    <x-input name="postalCode" label="Kode Pos (Opsional)" inputmode="numeric" wire:model="postalCode" placeholder="55281" />

                    <label for="isDefaultAddress" class="flex min-h-12 items-center gap-3 cursor-pointer">
                        <input id="isDefaultAddress" type="checkbox" wire:model="isDefault" class="checkbox">
                        <span class="text-sm font-bold text-ink">Jadikan alamat utama</span>
                    </label>
                </div>

                <div class="flex flex-wrap gap-3 pt-2">
                    <x-button type="submit" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading.remove wire:target="save">Simpan Alamat</span>
                        <span wire:loading wire:target="save">Menyimpan…</span>
                    </x-button>
                    <x-button variant="soft" wire:click="cancelForm">Batal</x-button>
                </div>
            </form>
        @endif

        @if ($addresses->isEmpty() && ! $showForm)
            <div class="card p-6">
                <x-empty-state message="Belum ada alamat tersimpan.">
                    <x-button icon="add" wire:click="startCreate">Tambah Alamat Pertama</x-button>
                </x-empty-state>
            </div>
        @elseif ($addresses->isNotEmpty())
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ($addresses as $addr)
                    <div wire:key="address-card-{{ $addr->id }}" @class([
                        'card p-5 space-y-3',
                        'border-[1.5px] border-burgundy' => $addr->is_default,
                    ])>
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="font-bold text-ink">{{ $addr->recipient }}</p>
                                <p class="text-xs text-muted">{{ $addr->phone }}</p>
                            </div>
                            @if ($addr->is_default)
                                <x-badge color="waiting">Utama</x-badge>
                            @endif
                        </div>

                        <div class="text-sm text-ink space-y-0.5">
                            <p>{{ $addr->address }}</p>
                            @if ($addr->destination_label)
                                <p class="text-xs font-medium text-burgundy">
                                    {{ $addr->destination_label }}@if ($addr->postal_code) · {{ $addr->postal_code }}@endif
                                </p>
                            @endif
                        </div>

                        <div class="flex flex-wrap gap-2 pt-1">
                            <x-button variant="secondary" size="sm" wire:click="startEdit({{ $addr->id }})">
                                Ubah
                            </x-button>

                            @unless ($addr->is_default)
                                <x-button variant="soft" size="sm" wire:click="setDefault({{ $addr->id }})">
                                    Jadikan Utama
                                </x-button>
                            @endunless

                            <x-button variant="soft" size="sm" wire:click="delete({{ $addr->id }})"
                                wire:confirm="Hapus alamat ini dari buku alamat?"
                                class="text-danger-fg">
                                Hapus
                            </x-button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
