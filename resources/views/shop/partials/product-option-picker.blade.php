<div x-data="{ sizeGuideOpen: false, openTab: 'desc' }"
    x-on:scroll-to-option.window="
        const el = document.getElementById('option-group-' + $event.detail.optionId);
        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
    "
    x-on:keydown.escape.window="sizeGuideOpen = false"
    class="pb-24 lg:pb-0">
    {{-- Rating placeholder (aktif penuh di F19) --}}
    <div class="flex items-center gap-1.5 text-sm font-medium text-muted">
        <x-icon name="star" :size="18" fill class="text-burgundy" />
        <span class="font-bold text-ink">Baru</span>
        <span>·</span>
        <span>Ulasan segera hadir</span>
    </div>

    {{-- Nama & Harga Real-time --}}
    <h1 class="heading h1 mt-2">{{ $product->name }}</h1>

    <div class="mt-3 flex flex-wrap items-baseline gap-3">
        <x-price :amount="$this->totalPrice" large />
        @if ($product->type->usesDownPayment())
            <span class="text-sm font-medium text-muted">
                (DP {{ $dpPercent }}%: <strong class="text-burgundy">{{ rupiah($this->dpAmount) }}</strong>)
            </span>
        @endif
    </div>

    {{-- Banner Info Estimasi / Stok --}}
    @if ($product->type->usesDownPayment())
        <x-info-banner icon="loopie:estimasi-pengerjaan" class="mt-5">
            Estimasi pengerjaan {{ $product->estimate_days_min }}–{{ $product->estimate_days_max }} hari · DP {{ $dpPercent }}%
        </x-info-banner>
    @else
        <x-info-banner icon="package_2" class="mt-5">
            @if ($product->stock > 0)
                Stok tersedia ({{ $product->stock }} pcs) · Siap kirim 1–2 hari kerja
            @else
                Stok produk ini sedang habis
            @endif
        </x-info-banner>
    @endif

    {{-- Grup Opsi Variasi --}}
    @if ($product->options->isNotEmpty())
        <div class="mt-6 space-y-5">
            @foreach ($product->options as $option)
                @php
                    $selectedValueId = $selectedOptions[$option->id] ?? null;
                    $selectedValue = $selectedValueId ? $option->values->firstWhere('id', (int) $selectedValueId) : null;
                    $isSizeOption = str_contains(strtolower($option->name), 'ukuran') || str_contains(strtolower($option->name), 'size');
                    $hasError = $missingOptionId === $option->id;
                @endphp

                <div id="option-group-{{ $option->id }}" wire:key="option-group-{{ $option->id }}"
                    @class(['rounded-input transition', 'ring-2 ring-danger-fg/30 p-3 -mx-3 bg-danger-bg/20' => $hasError])>
                    <div class="mb-2.5 flex items-center justify-between gap-3">
                        <p class="text-[15px] font-bold text-ink">
                            {{ $option->name }}@if ($selectedValue): <span class="font-medium text-muted">{{ $selectedValue->value }}</span>@endif
                        </p>

                        @if ($isSizeOption)
                            <button type="button" x-on:click="sizeGuideOpen = true"
                                class="inline-flex items-center gap-1 text-xs font-bold text-burgundy underline underline-offset-4 hover:text-burgundy-deep">
                                <x-icon name="straighten" :size="16" />
                                Panduan Ukuran
                            </button>
                        @endif
                    </div>

                    <div class="flex flex-wrap gap-2.5" role="radiogroup" aria-label="{{ $option->name }}">
                        @foreach ($option->values as $value)
                            @php
                                $isSelected = (int) $selectedValueId === $value->id;
                            @endphp
                            <button type="button"
                                wire:click="selectOption({{ $option->id }}, {{ $value->id }})"
                                wire:key="option-val-{{ $value->id }}"
                                role="radio"
                                aria-checked="{{ $isSelected ? 'true' : 'false' }}"
                                @class([
                                    'option inline-flex min-h-11 items-center gap-2',
                                    'option-selected' => $isSelected,
                                    'hover:border-burgundy' => ! $isSelected,
                                ])>
                                @if ($value->color_hex)
                                    <span class="size-4 shrink-0 rounded-full border border-line"
                                        style="background-color: {{ $value->color_hex }}"
                                        aria-hidden="true"></span>
                                @endif
                                <span>
                                    {{ $value->value }}
                                    @if ($value->extra_price > 0)
                                        <span class="text-burgundy">(+{{ rupiah($value->extra_price) }})</span>
                                    @endif
                                </span>
                            </button>
                        @endforeach
                    </div>

                    @if ($hasError)
                        <p role="alert" class="mt-2 text-xs font-bold text-danger-fg">{{ $validationHint }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    @elseif ($product->length_cm || $product->width_cm || $product->height_cm)
        <div class="mt-5">
            <button type="button" x-on:click="sizeGuideOpen = true"
                class="inline-flex items-center gap-1.5 text-sm font-bold text-burgundy underline underline-offset-4 hover:text-burgundy-deep">
                <x-icon name="straighten" :size="18" />
                Lihat Panduan Ukuran
            </button>
        </div>
    @endif

    {{-- Accordion: Deskripsi, Perawatan, Ulasan --}}
    <div class="mt-7 divide-y divide-line border-y border-line">
        <div>
            <button type="button" x-on:click="openTab = openTab === 'desc' ? null : 'desc'"
                :aria-expanded="openTab === 'desc'"
                class="flex min-h-12 w-full items-center justify-between gap-3 py-3.5 text-left font-bold text-ink">
                <span>Deskripsi</span>
                <x-icon name="expand_more" :size="20" class="text-burgundy transition-transform duration-200"
                    x-bind:class="openTab === 'desc' ? 'rotate-180' : ''" />
            </button>
            <div x-show="openTab === 'desc'" class="pb-4 text-sm leading-relaxed text-muted whitespace-pre-line">
                {{ $product->description ?: 'Produk rajutan handmade yang dibuat dengan teliti menggunakan benang pilihan.' }}
            </div>
        </div>

        <div>
            <button type="button" x-on:click="openTab = openTab === 'care' ? null : 'care'"
                :aria-expanded="openTab === 'care'"
                class="flex min-h-12 w-full items-center justify-between gap-3 py-3.5 text-left font-bold text-ink">
                <span class="inline-flex items-center gap-2">
                    <x-icon name="dry_cleaning" :size="18" class="text-burgundy" />
                    Perawatan Rajutan
                </span>
                <x-icon name="expand_more" :size="20" class="text-burgundy transition-transform duration-200"
                    x-bind:class="openTab === 'care' ? 'rotate-180' : ''" />
            </button>
            <div x-show="openTab === 'care'" x-cloak class="pb-4 text-sm leading-relaxed text-muted whitespace-pre-line">
                {{ $product->care_info ?: "Cuci manual dengan air dingin dan sabun lembut.\nJangan diperas terlalu kuat.\nKeringkan di tempat teduh." }}
            </div>
        </div>

        <div>
            <button type="button" x-on:click="openTab = openTab === 'reviews' ? null : 'reviews'"
                :aria-expanded="openTab === 'reviews'"
                class="flex min-h-12 w-full items-center justify-between gap-3 py-3.5 text-left font-bold text-ink">
                <span>Ulasan Pelanggan</span>
                <x-icon name="expand_more" :size="20" class="text-burgundy transition-transform duration-200"
                    x-bind:class="openTab === 'reviews' ? 'rotate-180' : ''" />
            </button>
            <div x-show="openTab === 'reviews'" x-cloak class="pb-4 text-sm text-muted">
                Belum ada ulasan untuk produk ini. Ulasan pembeli akan tampil setelah fitur ulasan tersedia.
            </div>
        </div>
    </div>

    {{-- Bar Aksi Desktop --}}
    <div class="mt-7 hidden items-center gap-3 lg:flex">
        <button type="button" disabled aria-label="Wishlist tersedia di Tahap 2" title="Wishlist segera hadir"
            class="inline-flex size-12 shrink-0 items-center justify-center rounded-full border border-line bg-white text-burgundy/75">
            <x-icon name="favorite" :size="22" />
        </button>

        <x-button variant="secondary" :href="$this->whatsappUrl" target="_blank" rel="noopener">
            Tanya via WA
        </x-button>

        @if ($product->type === \App\Enums\ProductType::Custom)
            <x-button :href="$customUrl" class="flex-1">
                Ajukan Custom
            </x-button>
        @else
            <x-button wire:click="addToCart" wire:loading.attr="disabled" icon="shopping_bag" class="flex-1"
                :disabled="$product->type === \App\Enums\ProductType::Ready && $product->stock < 1">
                <span wire:loading.remove wire:target="addToCart">
                    {{ $product->type === \App\Enums\ProductType::Ready && $product->stock < 1 ? 'Stok Habis' : 'Tambah ke Keranjang' }}
                </span>
                <span wire:loading wire:target="addToCart">Memeriksa…</span>
            </x-button>
        @endif
    </div>

    {{-- Sticky Bar Aksi Mobile (menggantikan bottom nav) --}}
    <div class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-white px-4 py-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] lg:hidden">
        <div class="mx-auto flex max-w-lg items-center gap-2.5">
            <button type="button" disabled aria-label="Wishlist tersedia di Tahap 2" title="Wishlist segera hadir"
                class="inline-flex size-12 shrink-0 items-center justify-center rounded-full border border-line bg-white text-burgundy/75">
                <x-icon name="favorite" :size="20" />
            </button>

            <x-button variant="secondary" :href="$this->whatsappUrl" target="_blank" rel="noopener" class="px-4 text-xs sm:text-sm">
                Tanya via WA
            </x-button>

            @if ($product->type === \App\Enums\ProductType::Custom)
                <x-button :href="$customUrl" class="flex-1 px-4 text-xs sm:text-sm">
                    Ajukan Custom
                </x-button>
            @else
                <x-button wire:click="addToCart" wire:loading.attr="disabled" icon="shopping_bag" class="flex-1 px-4 text-xs sm:text-sm"
                    :disabled="$product->type === \App\Enums\ProductType::Ready && $product->stock < 1">
                    <span wire:loading.remove wire:target="addToCart">
                        {{ $product->type === \App\Enums\ProductType::Ready && $product->stock < 1 ? 'Stok Habis' : 'Tambah ke Keranjang' }}
                    </span>
                    <span wire:loading wire:target="addToCart">Memeriksa…</span>
                </x-button>
            @endif
        </div>
    </div>

    {{-- Modal Panduan Ukuran --}}
    <div x-show="sizeGuideOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="size-guide-title">
        <div x-on:click="sizeGuideOpen = false" class="fixed inset-0 bg-burgundy-deep/50"></div>

        <div class="card relative z-60 w-full max-w-md p-6">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="overline-text">Referensi Ukuran</p>
                    <h2 id="size-guide-title" class="heading h3 mt-1">Panduan Ukuran</h2>
                </div>
                <button type="button" x-on:click="sizeGuideOpen = false" aria-label="Tutup panduan ukuran"
                    class="icon-btn -mr-2 -mt-2 text-burgundy">
                    <x-icon name="close" :size="22" />
                </button>
            </div>

            <div class="mt-4 space-y-3 text-sm text-ink">
                @if ($product->length_cm || $product->width_cm || $product->height_cm)
                    <div class="rounded-input border border-line bg-canvas p-4">
                        <p class="font-bold text-burgundy">Dimensi Standar Produk</p>
                        <p class="mt-1 text-muted">
                            Panjang {{ $product->length_cm ?? '-' }} cm × Lebar {{ $product->width_cm ?? '-' }} cm × Tinggi {{ $product->height_cm ?? '-' }} cm
                        </p>
                    </div>
                @endif

                <ul class="space-y-2 text-muted">
                    <li><strong class="text-ink">Sarung Tumbler 500 ml:</strong> diameter ± 7,5 cm, tinggi ± 17 cm.</li>
                    <li><strong class="text-ink">Sarung Tumbler 750 ml:</strong> diameter ± 8,5 cm, tinggi ± 20 cm.</li>
                    <li><strong class="text-ink">Sarung Tumbler 1 L:</strong> diameter ± 9,5 cm, tinggi ± 22 cm.</li>
                    <li><strong class="text-ink">Toleransi rajutan handmade:</strong> ± 1–2 cm karena dikerjakan manual dengan tangan.</li>
                </ul>
            </div>

            <div class="mt-6">
                <x-button x-on:click="sizeGuideOpen = false" class="w-full">Mengerti</x-button>
            </div>
        </div>
    </div>
</div>
