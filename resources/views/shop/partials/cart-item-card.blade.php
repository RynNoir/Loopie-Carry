@php
    $product = $item['product'];
    $thumb = $product->images->first();
    $key = $item['key'];
@endphp

<div wire:key="cart-item-{{ $key }}" class="card p-4 sm:p-5">
    <div class="flex gap-4">
        <a href="{{ route('product.show', $product->slug) }}"
            class="size-22 shrink-0 overflow-hidden rounded-input border border-line bg-mist sm:size-24">
            @if ($thumb)
                <img src="{{ $thumb->url() }}" alt="{{ $product->name }}" width="96" height="96" class="h-full w-full object-cover">
            @else
                <div class="flex h-full w-full items-center justify-center text-burgundy/60">
                    <x-icon.loopie :name="$product->category?->icon ?? 'kategori-tas'" size="32" />
                </div>
            @endif
        </a>

        <div class="min-w-0 flex-1">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <a href="{{ route('product.show', $product->slug) }}" class="font-bold text-ink hover:text-burgundy hover:underline line-clamp-2">
                        {{ $product->name }}
                    </a>

                    @if ($item['option_summary'] !== '')
                        <p class="mt-0.5 text-xs text-muted sm:text-sm">{{ $item['option_summary'] }}</p>
                    @endif
                </div>

                <button type="button"
                    wire:click="remove('{{ $key }}')"
                    wire:loading.attr="disabled"
                    aria-label="Hapus {{ $product->name }}"
                    class="icon-btn -mr-2 -mt-2 text-muted hover:text-danger-fg">
                    <x-icon name="delete" :size="20" />
                </button>
            </div>

            <div class="mt-2 flex flex-wrap items-center gap-2">
                <x-type-label :type="$product->type" />

                @if ($item['stock_exceeded'])
                    <span role="alert" class="text-xs font-bold text-danger-fg">
                        Stok tersisa {{ $product->stock }} pcs
                    </span>
                @endif
            </div>

            <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <x-price :amount="$item['line_total']" />
                    @if ($item['qty'] > 1)
                        <p class="text-xs text-muted">{{ rupiah($item['unit_price']) }} / pcs</p>
                    @endif
                </div>

                <div class="inline-flex h-11 items-center rounded-full border border-line bg-canvas px-1">
                    <button type="button"
                        wire:click="decrement('{{ $key }}')"
                        wire:loading.attr="disabled"
                        @disabled($item['qty'] <= 1)
                        aria-label="Kurangi jumlah {{ $product->name }}"
                        class="inline-flex size-9 items-center justify-center rounded-full text-burgundy transition hover:bg-mist disabled:opacity-40">
                        <x-icon name="remove" :size="18" />
                    </button>

                    <span class="min-w-8 text-center text-sm font-bold text-ink">{{ $item['qty'] }}</span>

                    <button type="button"
                        wire:click="increment('{{ $key }}')"
                        wire:loading.attr="disabled"
                        @disabled($product->type === \App\Enums\ProductType::Ready && $item['qty'] >= $product->stock)
                        aria-label="Tambah jumlah {{ $product->name }}"
                        class="inline-flex size-9 items-center justify-center rounded-full text-burgundy transition hover:bg-mist disabled:opacity-40">
                        <x-icon name="add" :size="18" />
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
