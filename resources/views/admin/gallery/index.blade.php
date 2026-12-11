<div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
    @if ($items->isEmpty())
        <x-card><x-empty-state message="Belum ada foto galeri." /></x-card>
    @else
        <ul class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-2 2xl:grid-cols-3">
            @foreach ($items as $item)
                <li wire:key="gallery-{{ $item->id }}">
                    <x-card padding="none">
                        <img src="{{ $item->url() }}" alt="{{ $item->title }}" width="400" height="400" loading="lazy" class="aspect-square w-full object-cover">
                        <div class="p-4">
                            <p class="truncate font-bold text-burgundy">{{ $item->title }}</p>
                            <p class="truncate text-sm text-muted">{{ $item->product?->name ?? 'Tanpa produk' }}</p>
                            <div class="-mx-2 mt-2 flex justify-between text-burgundy">
                                <button type="button" wire:click="move({{ $item->id }}, -1)" @disabled($loop->first) class="icon-btn disabled:opacity-40" aria-label="Majukan {{ $item->title }}"><x-icon name="arrow_back" /></button>
                                <button type="button" wire:click="move({{ $item->id }}, 1)" @disabled($loop->last) class="icon-btn disabled:opacity-40" aria-label="Mundurkan {{ $item->title }}"><x-icon name="arrow_forward" /></button>
                                <button type="button" wire:click="edit({{ $item->id }})" x-on:click="document.getElementById('form-galeri').scrollIntoView()" class="icon-btn" aria-label="Edit {{ $item->title }}"><x-icon name="edit" /></button>
                                <button type="button" wire:click="delete({{ $item->id }})" wire:confirm="Hapus foto {{ $item->title }}?" class="icon-btn text-danger-fg" aria-label="Hapus {{ $item->title }}"><x-icon name="delete" /></button>
                            </div>
                        </div>
                    </x-card>
                </li>
            @endforeach
        </ul>
    @endif

    <form id="form-galeri" wire:submit="save" class="scroll-mt-24 max-xl:order-first">
        <x-card :title="$editingId ? 'Edit Foto' : 'Tambah Foto'" class="space-y-5">
            <div>
                <label for="photo" class="flex aspect-video cursor-pointer flex-col items-center justify-center gap-2 overflow-hidden rounded-input border-2 border-dashed border-line bg-canvas text-burgundy has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-burgundy">
                    @if ($photo)
                        <img src="{{ $photo->temporaryUrl() }}" alt="Foto yang dipilih" class="size-full object-cover">
                    @elseif ($current = $items->firstWhere('id', $editingId))
                        <img src="{{ $current->url() }}" alt="Foto saat ini" class="size-full object-cover">
                    @else
                        <x-icon name="add_photo_alternate" :size="32" />
                        <span class="text-sm font-bold">Pilih foto</span>
                    @endif
                    <input id="photo" type="file" accept="image/jpeg,image/png,image/webp" wire:model="photo" class="sr-only">
                </label>
                <p class="mt-2 text-[13px] text-muted"><span wire:loading wire:target="photo">Mengunggah foto…</span><span wire:loading.remove wire:target="photo">JPG, PNG, atau WebP, maks. 5 MB.</span></p>
                @error('photo') <p role="alert" class="mt-2 text-sm text-danger-fg">{{ $message }}</p> @enderror
            </div>
            <x-input name="title" label="Judul" wire:model="title" maxlength="100" />
            <x-input name="productId" label="Produk terkait (opsional)" type="select" wire:model="productId">
                <option value="">Tanpa produk</option>
                @foreach ($products as $product)
                    <option value="{{ $product->id }}">{{ $product->name }}</option>
                @endforeach
            </x-input>
            <div class="flex gap-3">
                <x-button type="submit" wire:loading.attr="disabled" wire:target="photo, save">Simpan</x-button>
                @if ($editingId)
                    <x-button variant="secondary" wire:click="cancel">Batal</x-button>
                @endif
            </div>
        </x-card>
    </form>
</div>
