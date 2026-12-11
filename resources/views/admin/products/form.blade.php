<div x-data="{
        busy: false,
        async add(input) {
            const files = [...input.files];
            input.value = '';
            this.busy = true;
            {{-- Satu per satu agar tidak melewati batas total unggahan server. --}}
            for (const file of files) {
                if (file.size > 5 * 1024 * 1024) {
                    $dispatch('toast', { message: file.name + ' lebih dari 5 MB.', type: 'error' });
                    continue;
                }
                await new Promise(done => $wire.upload('incoming', file, done, done));
            }
            this.busy = false;
        },
    }">
    <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
        <div class="min-w-0 space-y-6">
            {{-- Foto --}}
            <x-card title="Foto Produk">
                <ul wire:sort="sortPhoto" class="flex flex-wrap gap-3">
                    @foreach ($photoUrls as $key => $url)
                        <li wire:key="photo-{{ $key }}" wire:sort:item="{{ $key }}" class="w-32">
                            <div class="relative overflow-hidden rounded-input border-2 {{ $loop->first ? 'border-burgundy' : 'border-line' }}">
                                <img src="{{ $url }}" alt="Foto {{ $loop->iteration }}" draggable="false" class="aspect-square w-full cursor-grab object-cover">
                                @if ($loop->first)
                                    <span class="badge absolute left-2 top-2 bg-burgundy text-white">Utama</span>
                                @endif
                            </div>
                            <div wire:sort:ignore class="flex justify-between text-burgundy">
                                <button type="button" wire:click="movePhoto('{{ $key }}', -1)" @disabled($loop->first) class="icon-btn w-10 disabled:opacity-40" aria-label="Majukan foto {{ $loop->iteration }}"><x-icon name="chevron_left" /></button>
                                <button type="button" wire:click="removePhoto('{{ $key }}')" class="icon-btn w-10 text-danger-fg" aria-label="Hapus foto {{ $loop->iteration }}"><x-icon name="delete" :size="20" /></button>
                                <button type="button" wire:click="movePhoto('{{ $key }}', 1)" @disabled($loop->last) class="icon-btn w-10 disabled:opacity-40" aria-label="Mundurkan foto {{ $loop->iteration }}"><x-icon name="chevron_right" /></button>
                            </div>
                        </li>
                    @endforeach
                    @if ($photoUrls->count() < $maxPhotos)
                        <li wire:key="photo-add" wire:sort:ignore>
                            <label class="flex size-32 cursor-pointer flex-col items-center justify-center gap-1 rounded-input border-2 border-dashed border-line bg-canvas text-sm font-bold text-burgundy has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-burgundy">
                                <x-icon name="add_photo_alternate" :size="28" />
                                <span x-text="busy ? 'Mengunggah…' : 'Tambah'">Tambah</span>
                                <input type="file" multiple accept="image/jpeg,image/png,image/webp" class="sr-only" x-on:change="add($el)" :disabled="busy">
                            </label>
                        </li>
                    @endif
                </ul>
                <p class="mt-3 text-[13px] text-muted">Seret foto untuk mengatur urutan. Maks. {{ $maxPhotos }} foto, masing-masing 5 MB.</p>
                @error('incoming') <p role="alert" class="mt-2 text-sm text-danger-fg">{{ $message }}</p> @enderror
                @error('photos') <p role="alert" class="mt-2 text-sm text-danger-fg">{{ $message }}</p> @enderror
            </x-card>

            {{-- Data --}}
            <x-card title="Data Produk">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-input name="name" label="Nama produk" wire:model="name" maxlength="120" class="sm:col-span-2" />
                    <x-input name="category_id" label="Kategori" type="select" wire:model.live="category_id">
                        <option value="">Pilih kategori</option>
                        @foreach ($categories as $item)
                            <option value="{{ $item->id }}">{{ $item->name }}</option>
                        @endforeach
                    </x-input>
                    <x-input name="type" label="Tipe produk" type="select" wire:model.live="type">
                        @foreach ($types as $item)
                            <option value="{{ $item->value }}">{{ $item->label() }}</option>
                        @endforeach
                    </x-input>
                    <x-input name="base_price" label="Harga dasar (Rp)" inputmode="numeric" placeholder="55000" wire:model="base_price" />
                    @if ($isReady)
                        <x-input wire:key="stock" name="stock" label="Stok" type="number" min="0" wire:model="stock" />
                    @endif
                    <x-input name="weight_gram" label="Berat (gram)" type="number" min="1" wire:model="weight_gram" hint="Dipakai untuk menghitung ongkir." />

                    <fieldset class="sm:col-span-2">
                        <legend class="mb-2 font-bold">Estimasi pengerjaan (hari){{ $isReady ? ', opsional' : '' }}</legend>
                        <div class="grid grid-cols-2 gap-4">
                            <x-input name="estimate_days_min" label="Tercepat" type="number" min="1" wire:model="estimate_days_min" />
                            <x-input name="estimate_days_max" label="Terlama" type="number" min="1" wire:model="estimate_days_max" />
                        </div>
                    </fieldset>

                    <fieldset class="sm:col-span-2">
                        <legend class="mb-2 font-bold">Dimensi (cm), {{ $needsDimensions ? 'wajib untuk kategori ini' : 'opsional' }}</legend>
                        <div class="grid grid-cols-3 gap-3 sm:gap-4">
                            <x-input name="length_cm" label="Panjang" type="number" min="1" wire:model="length_cm" />
                            <x-input name="width_cm" label="Lebar" type="number" min="1" wire:model="width_cm" />
                            <x-input name="height_cm" label="Tinggi" type="number" min="1" wire:model="height_cm" />
                        </div>
                    </fieldset>

                    <label class="flex min-h-11 items-center gap-3 sm:col-span-2">
                        <input type="checkbox" class="checkbox" wire:model="is_featured">
                        Jadikan produk unggulan di beranda
                    </label>
                </div>
            </x-card>

            {{-- Opsi --}}
            <x-card>
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <h2 class="heading h3">Opsi Variasi Produk</h2>
                    <x-button variant="soft" size="sm" icon="add" wire:click="addOption">Tambah Opsi</x-button>
                </div>
                @error('options') <p role="alert" class="mb-3 text-sm text-danger-fg">{{ $message }}</p> @enderror

                @if (! $options)
                    <p class="text-muted">Belum ada opsi. Contoh: Warna, Ukuran, atau Model Jinjingan.</p>
                @endif

                <div class="space-y-4">
                    @foreach ($options as $i => $option)
                        <div wire:key="option-{{ $option['key'] }}-{{ $i }}" class="rounded-input border border-line bg-canvas p-4">
                            <div class="flex items-start gap-2">
                                <x-input :name="'options.'.$i.'.name'" :label="'Grup '.($i + 1)" placeholder="Warna" wire:model="options.{{ $i }}.name" class="flex-1 [&_.input]:bg-white" />
                                <button type="button" wire:click="removeOption({{ $i }})" wire:confirm="Hapus grup opsi ini?" class="icon-btn mt-9 text-danger-fg" aria-label="Hapus grup {{ $i + 1 }}"><x-icon name="delete" /></button>
                            </div>
                            @error("options.$i.values") <p role="alert" class="mt-2 text-sm text-danger-fg">{{ $message }}</p> @enderror

                            <ul class="mt-4 space-y-3">
                                @foreach ($option['values'] as $j => $value)
                                    @php($path = "options.$i.values.$j")
                                    <li wire:key="value-{{ $value['key'] }}-{{ $i }}-{{ $j }}" class="grid grid-cols-[minmax(0,1fr)_44px] items-start gap-x-2 gap-y-3 border-t border-line pt-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_44px] 2xl:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)_minmax(0,1.3fr)_44px]">
                                        <x-input :name="$path.'.value'" label="Pilihan" placeholder="Pink" wire:model="{{ $path }}.value" class="[&_.input]:bg-white [&_.input]:px-4" />
                                        <x-input :name="$path.'.extra_price'" label="Harga +Rp" placeholder="0" inputmode="numeric" wire:model="{{ $path }}.extra_price" class="max-sm:col-span-2 max-sm:row-start-2 [&_.input]:bg-white [&_.input]:px-4" />
                                        <div class="flex items-start gap-2 max-sm:col-span-2 max-sm:row-start-3 sm:max-2xl:col-span-2 sm:max-2xl:row-start-2">
                                            <x-input :name="$path.'.color_hex'" label="Warna (opsional)" placeholder="#E8B4B8" maxlength="7" wire:model="{{ $path }}.color_hex" class="min-w-0 flex-1 [&_.input]:bg-white [&_.input]:px-4" />
                                            <input type="color" aria-label="Pilih warna" class="mt-8 h-13 w-12 shrink-0 cursor-pointer rounded-input border border-line bg-white p-1"
                                                :value="/^#[0-9a-f]{6}$/i.test($wire.options[{{ $i }}]?.values[{{ $j }}]?.color_hex) ? $wire.options[{{ $i }}].values[{{ $j }}].color_hex : '#ffffff'"
                                                x-on:input="$wire.options[{{ $i }}].values[{{ $j }}].color_hex = $el.value.toUpperCase()">
                                        </div>
                                        <button type="button" wire:click="removeValue({{ $i }}, {{ $j }})" @disabled(count($option['values']) === 1) class="icon-btn mt-9 text-danger-fg disabled:opacity-40 max-sm:col-start-2 max-sm:row-start-1 sm:max-2xl:col-start-3 sm:max-2xl:row-start-1" aria-label="Hapus pilihan {{ $j + 1 }}"><x-icon name="close" /></button>
                                    </li>
                                @endforeach
                            </ul>
                            <x-button variant="soft" size="sm" icon="add" class="mt-4" wire:click="addValue({{ $i }})">Tambah Pilihan</x-button>
                        </div>
                    @endforeach
                </div>
            </x-card>
        </div>

        <div class="space-y-6">
            {{-- Tempat panel "Buat dengan AI" (F06, Velisa). --}}
            @includeIf('admin.products.ai-panel')

            <x-card title="Deskripsi" class="space-y-5">
                <x-input name="description" label="Deskripsi produk" type="textarea" rows="6" wire:model="description" />
                <x-input name="care_info" label="Info perawatan" type="textarea" rows="4" wire:model="care_info" />
                <x-input name="caption_medsos" label="Caption Instagram/TikTok" type="textarea" rows="4" wire:model="caption_medsos" />
            </x-card>
        </div>
    </div>

    <div class="sticky bottom-0 z-20 -mx-4 -mb-4 mt-6 flex gap-3 border-t border-line bg-white p-4 lg:-mx-10 lg:-mb-10 lg:justify-end lg:px-10">
        <x-button variant="secondary" class="flex-1 max-lg:px-3 lg:flex-none" wire:click="saveDraft" wire:loading.attr="disabled" x-bind:disabled="busy">Simpan Draf</x-button>
        <x-button class="flex-1 max-lg:px-3 lg:flex-none" wire:click="publish" wire:loading.attr="disabled" x-bind:disabled="busy">{{ $wasActive ? 'Simpan Perubahan' : 'Publikasikan' }}</x-button>
    </div>
</div>
