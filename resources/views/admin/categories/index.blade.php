<div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
    <x-card padding="none">
        @if ($categories->isEmpty())
            <x-empty-state message="Belum ada kategori." />
        @endif
        <ul>
            @foreach ($categories as $category)
                <li wire:key="category-{{ $category->id }}" class="flex items-center gap-3 border-b border-line-soft p-4 last:border-0 lg:px-6">
                    <span class="hidden size-12 shrink-0 items-center justify-center rounded-input bg-mist text-burgundy sm:flex">
                        @if ($category->icon)
                            <x-icon :name="'loopie:'.$category->icon" />
                        @else
                            <x-icon name="category" />
                        @endif
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="font-bold text-burgundy">{{ $category->name }}</p>
                        <p class="text-sm text-muted">{{ $category->products_count }} produk</p>
                    </div>
                    <div class="flex shrink-0 text-burgundy">
                        <button type="button" wire:click="move({{ $category->id }}, -1)" @disabled($loop->first) class="icon-btn max-sm:w-9 disabled:opacity-40" aria-label="Naikkan {{ $category->name }}"><x-icon name="arrow_upward" /></button>
                        <button type="button" wire:click="move({{ $category->id }}, 1)" @disabled($loop->last) class="icon-btn max-sm:w-9 disabled:opacity-40" aria-label="Turunkan {{ $category->name }}"><x-icon name="arrow_downward" /></button>
                        <button type="button" wire:click="edit({{ $category->id }})" x-on:click="document.getElementById('form-kategori').scrollIntoView()" class="icon-btn max-sm:w-9" aria-label="Edit {{ $category->name }}"><x-icon name="edit" /></button>
                        <button type="button" wire:click="delete({{ $category->id }})" wire:confirm="Hapus kategori {{ $category->name }}?" class="icon-btn max-sm:w-9 text-danger-fg" aria-label="Hapus {{ $category->name }}"><x-icon name="delete" /></button>
                    </div>
                </li>
            @endforeach
        </ul>
    </x-card>

    <form id="form-kategori" wire:submit="save" class="scroll-mt-24">
        <x-card :title="$editingId ? 'Edit Kategori' : 'Tambah Kategori'" class="space-y-5">
            <x-input name="name" label="Nama kategori" wire:model="name" maxlength="60" />
            <fieldset>
                <legend class="label">Ikon</legend>
                <div class="flex flex-wrap gap-3">
                    @foreach ($icons as $item)
                        <label wire:key="icon-{{ $item }}" class="option flex size-14 cursor-pointer items-center justify-center p-0 text-burgundy has-checked:border-burgundy has-checked:bg-mist has-checked:ring-1 has-checked:ring-burgundy has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-burgundy">
                            <input type="radio" wire:model="icon" value="{{ $item }}" class="sr-only" aria-label="{{ Str::headline(Str::after($item, 'kategori-')) }}">
                            <x-icon :name="'loopie:'.$item" :size="28" />
                        </label>
                    @endforeach
                </div>
                @error('icon') <p role="alert" class="mt-2 text-sm text-danger-fg">{{ $message }}</p> @enderror
            </fieldset>
            <div class="flex gap-3">
                <x-button type="submit" wire:loading.attr="disabled">Simpan</x-button>
                @if ($editingId)
                    <x-button variant="secondary" wire:click="cancel">Batal</x-button>
                @endif
            </div>
        </x-card>
    </form>
</div>
