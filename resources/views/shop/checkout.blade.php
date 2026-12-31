<section class="bg-canvas py-6 pb-32 sm:py-10 lg:py-12 lg:pb-14">
    <div class="container-page">
        <div class="mb-6 hidden items-baseline justify-between gap-4 lg:flex">
            <h1 class="heading h1">Checkout</h1>
            <a href="{{ route('cart') }}" class="link text-sm">Kembali ke Keranjang</a>
        </div>

        <h1 class="sr-only lg:hidden">Checkout</h1>

        {{-- Stepper Alamat › Pengiriman › Pembayaran --}}
        <nav aria-label="Tahap checkout" class="mb-6 flex items-center justify-center gap-2 text-sm font-bold sm:gap-3">
            <span @class([
                'pb-1 transition',
                'border-b-2 border-burgundy text-burgundy' => $activeStep === 1,
                'text-muted' => $activeStep !== 1,
            ])>Alamat</span>
            <x-icon name="chevron_right" :size="18" class="text-muted" />
            <span @class([
                'pb-1 transition',
                'border-b-2 border-burgundy text-burgundy' => $activeStep === 2,
                'text-muted' => $activeStep !== 2,
            ])>Pengiriman</span>
            <x-icon name="chevron_right" :size="18" class="text-muted" />
            <span @class([
                'pb-1 transition',
                'border-b-2 border-burgundy text-burgundy' => $activeStep === 3,
                'text-muted' => $activeStep !== 3,
            ])>Pembayaran</span>
        </nav>

        <form wire:submit="placeOrder" class="grid gap-8 lg:grid-cols-12 lg:items-start">
            {{-- Kolom Kiri: Alamat, Kurir, Pembayaran --}}
            <div class="space-y-6 lg:col-span-7 xl:col-span-8">
                @if ($isPreorder)
                    <x-info-banner icon="timer">
                        Pesanan Pre-order dibayar DP {{ $dpPercent }}% dulu. Batas bayar DP {{ $policyHours }} jam setelah pesanan dibuat.
                    </x-info-banner>
                @endif

                {{-- 1. Data Pembeli & Alamat Pengiriman --}}
                <div class="card p-5 sm:p-6 space-y-5">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="heading h3 inline-flex items-center gap-2">
                            <x-icon name="location_on" :size="22" class="text-burgundy" />
                            Alamat Pengiriman
                        </h2>
                        <x-type-label :type="$checkoutType" />
                    </div>

                    @include('shop.partials.saved-addresses', [
                        'savedAddresses' => $savedAddresses,
                        'selectedAddressId' => $selectedAddressId,
                    ])

                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-input name="guestName" label="Nama Penerima" wire:model="guestName" placeholder="Contoh: Nadia Putri" required />
                        <x-input name="guestPhone" label="Nomor WhatsApp / HP" type="tel" wire:model="guestPhone" placeholder="0812-xxxx-xxxx" required />
                    </div>

                    <x-input name="guestEmail" label="Email (Opsional)" type="email" wire:model="guestEmail" placeholder="nama@email.com"
                        hint="Untuk cadangan informasi pesanan jika diperlukan." />

                    {{-- Autocomplete Tujuan RajaOngkir --}}
                    <div>
                        <label for="destinationSearch" class="label">Kecamatan / Kota Tujuan</label>

                        @if ($destinationId !== '')
                            <div class="flex items-start justify-between gap-3 rounded-input border-[1.5px] border-burgundy bg-mist px-4 py-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold uppercase tracking-wider text-burgundy">Tujuan Terpilih</p>
                                    <p class="mt-0.5 text-sm font-bold text-ink">{{ $destinationLabel }}</p>
                                </div>
                                <button type="button" wire:click="clearDestination"
                                    class="shrink-0 text-sm font-bold text-burgundy underline underline-offset-4 hover:text-burgundy-deep">
                                    Ubah
                                </button>
                            </div>
                        @else
                            <div class="relative">
                                <input id="destinationSearch"
                                    type="text"
                                    wire:model.live.debounce.350ms="destinationSearch"
                                    placeholder="Ketik kecamatan atau kota (min. 2 huruf), mis. Depok Sleman"
                                    autocomplete="off"
                                    @class(['input', 'input-error' => $errors->has('destinationId')]) />

                                @if ($destinationSearched)
                                    <div class="mt-2 max-h-60 overflow-y-auto rounded-input border border-line bg-white shadow-[var(--shadow-float)]">
                                        @forelse ($destinationResults as $index => $dest)
                                            <button type="button"
                                                wire:key="dest-opt-{{ $dest['id'] }}-{{ $index }}"
                                                wire:click="selectDestination({{ $index }})"
                                                class="flex min-h-11 w-full items-center justify-between gap-3 border-b border-line-soft px-4 py-3 text-left text-sm text-ink last:border-b-0 hover:bg-mist">
                                                <span class="font-medium">{{ $dest['label'] }}</span>
                                                <span class="shrink-0 text-xs font-bold text-burgundy">Pilih</span>
                                            </button>
                                        @empty
                                            <p class="px-4 py-3 text-sm text-muted">
                                                Kecamatan/kota tidak ditemukan. Coba kata kunci lain.
                                            </p>
                                        @endforelse
                                    </div>
                                @endif
                            </div>
                        @endif

                        @error('destinationId')
                            <p role="alert" class="mt-2 text-sm text-danger-fg">{{ $message }}</p>
                        @enderror
                    </div>

                    <x-input name="address" label="Alamat Lengkap" type="textarea" wire:model="address"
                        placeholder="Nama jalan, nomor rumah, RT/RW, patokan" required />

                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-input name="postalCode" label="Kode Pos (Opsional)" inputmode="numeric" wire:model="postalCode" placeholder="55281" />
                        <x-input name="notes" label="Catatan Pesanan (Opsional)" wire:model="notes" placeholder="Catatan warna pita, ucapan, dll." />
                    </div>

                    @auth
                        @if ($selectedAddressId === null)
                            <label for="saveNewAddress" class="flex items-center gap-3 cursor-pointer pt-1">
                                <input id="saveNewAddress" type="checkbox" wire:model="saveNewAddress" class="checkbox">
                                <span class="text-sm text-ink">Simpan alamat ini ke buku alamat saya</span>
                            </label>
                        @endif
                    @endauth
                </div>

                {{-- 2. Pilih Pengiriman --}}
                <div class="card p-5 sm:p-6 space-y-4">
                    <h2 class="heading h3 inline-flex items-center gap-2">
                        <x-icon name="local_shipping" :size="22" class="text-burgundy" />
                        Pilih Pengiriman
                    </h2>

                    @if ($destinationId === '')
                        <p class="rounded-input border border-line bg-canvas px-4 py-3 text-sm text-muted">
                            Pilih kecamatan atau kota tujuan terlebih dahulu untuk menghitung pilihan kurir dan ongkos kirim.
                        </p>
                    @elseif ($shippingFallback)
                        <div role="alert" class="flex items-start gap-3 rounded-input border border-line bg-mist px-4 py-3.5 text-sm font-bold text-burgundy">
                            <x-icon name="warning" :size="20" class="mt-0.5 shrink-0" />
                            <p>{{ $shippingMessage }} Kamu tetap bisa melanjutkan pembuatan pesanan.</p>
                        </div>
                    @else
                        <div class="space-y-3" role="radiogroup" aria-label="Pilih kurir pengiriman">
                            @foreach ($shippingServices as $service)
                                @php
                                    $key = $this->serviceKey($service);
                                    $isSelected = $selectedShippingKey === $key;
                                @endphp
                                <button type="button"
                                    wire:key="courier-{{ $key }}"
                                    wire:click="selectShipping('{{ $key }}')"
                                    role="radio"
                                    aria-checked="{{ $isSelected ? 'true' : 'false' }}"
                                    @class([
                                        'flex min-h-16 w-full items-center justify-between gap-4 rounded-[20px] border px-4 py-3.5 text-left transition',
                                        'border-[1.5px] border-burgundy bg-mist' => $isSelected,
                                        'border-line bg-white hover:border-burgundy' => ! $isSelected,
                                    ])>
                                    <div class="flex items-center gap-3 min-w-0">
                                        <span @class([
                                            'inline-flex size-5 shrink-0 items-center justify-center rounded-full border',
                                            'border-burgundy bg-burgundy' => $isSelected,
                                            'border-line bg-white' => ! $isSelected,
                                        ]) aria-hidden="true">
                                            @if ($isSelected)
                                                <span class="size-2 rounded-full bg-white"></span>
                                            @endif
                                        </span>

                                        <div class="min-w-0">
                                            <p class="font-bold text-ink">
                                                {{ strtoupper($service['courier']) }} {{ $service['service'] }}
                                            </p>
                                            <p class="text-xs text-muted sm:text-sm">
                                                {{ $service['description'] ?: $service['courier_name'] }}
                                                @if ($service['etd'] !== '')
                                                    · Estimasi {{ $service['etd'] }}
                                                @endif
                                            </p>
                                        </div>
                                    </div>

                                    <span class="shrink-0 font-bold text-burgundy">{{ rupiah($service['cost']) }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endif

                    @error('selectedShippingKey')
                        <p role="alert" class="text-sm text-danger-fg">{{ $message }}</p>
                    @enderror
                </div>

                {{-- 3. Metode Pembayaran & Kebijakan --}}
                <div class="card p-5 sm:p-6 space-y-4">
                    <h2 class="heading h3 inline-flex items-center gap-2">
                        <x-icon name="payments" :size="22" class="text-burgundy" />
                        Metode Pembayaran
                    </h2>

                    <div class="rounded-[20px] border-[1.5px] border-burgundy bg-mist p-4">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="font-bold text-ink">Transfer Bank / QRIS Manual</p>
                                <p class="mt-0.5 text-xs text-muted sm:text-sm">
                                    Nomor rekening & QRIS toko tampil di halaman instruksi setelah pesanan dibuat.
                                </p>
                            </div>
                            <x-icon name="account_balance" :size="22" class="shrink-0 text-burgundy" />
                        </div>
                    </div>

                    @if ($isPreorder)
                        <div class="pt-1">
                            <label for="agreedPolicy" class="flex items-start gap-3 cursor-pointer">
                                <input id="agreedPolicy" type="checkbox" wire:model="agreedPolicy" class="checkbox mt-0.5">
                                <span class="text-sm text-ink">
                                    Saya menyetujui
                                    <a href="{{ menu_url('faq') }}" target="_blank" rel="noopener" class="link">Kebijakan Pre-order</a>
                                    (DP {{ $dpPercent }}%, revisi, batas pelunasan, dan pembatalan).
                                </span>
                            </label>
                            @error('agreedPolicy')
                                <p role="alert" class="mt-2 text-sm text-danger-fg">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <p class="inline-flex items-center gap-2 text-xs text-muted">
                        <x-icon name="lock" :size="16" />
                        Harga, DP, dan ongkir selalu dihitung ulang dan diverifikasi di server.
                    </p>
                </div>
            </div>

            {{-- Kolom Kanan: Ringkasan Pesanan (Sticky Desktop) --}}
            <aside class="lg:sticky lg:top-24 lg:col-span-5 xl:col-span-4">
                <div class="card p-6 space-y-4">
                    <h2 class="heading h3">Ringkasan Pesanan</h2>

                    <ul class="divide-y divide-line-soft">
                        @foreach ($checkoutItems as $item)
                            <li wire:key="summary-item-{{ $item['key'] }}" class="flex items-start justify-between gap-3 py-2.5 first:pt-0 last:pb-0 text-sm">
                                <div class="min-w-0">
                                    <p class="font-bold text-ink">{{ $item['product']->name }} × {{ $item['qty'] }}</p>
                                    @if ($item['option_summary'] !== '')
                                        <p class="text-xs text-muted">{{ $item['option_summary'] }}</p>
                                    @endif
                                </div>
                                <span class="shrink-0 font-bold text-ink">{{ rupiah($item['line_total']) }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <div class="border-t border-line-soft pt-3 space-y-2 text-sm">
                        <div class="flex items-center justify-between gap-3 text-muted">
                            <span>Subtotal produk ({{ $totalQty }} barang)</span>
                            <span class="font-bold text-ink">{{ rupiah($subtotal) }}</span>
                        </div>

                        <div class="flex items-center justify-between gap-3 text-muted">
                            <span>
                                Ongkir
                                @if ($selectedService !== null)
                                    ({{ strtoupper($selectedService['courier']) }} {{ $selectedService['service'] }})
                                @endif
                            </span>
                            @if ($shippingFallback)
                                <span class="font-bold text-burgundy">Dikonfirmasi admin</span>
                            @elseif ($shippingCost !== null)
                                <span class="font-bold text-ink">{{ rupiah($shippingCost) }}</span>
                            @else
                                <span>Pilih tujuan</span>
                            @endif
                        </div>
                    </div>

                    <div class="border-t border-line pt-3 flex items-baseline justify-between gap-3">
                        <span class="font-bold text-ink">Total pesanan</span>
                        @if ($shippingFallback)
                            <span class="text-sm font-bold text-burgundy">{{ rupiah($subtotal) }} + ongkir</span>
                        @else
                            <x-price :amount="$totalOrder" large />
                        @endif
                    </div>

                    @if ($isPreorder)
                        <div class="rounded-input bg-burgundy p-4 text-white">
                            <div class="flex items-baseline justify-between gap-3">
                                <span class="text-sm font-bold">Bayar sekarang (DP {{ $dpPercent }}%)</span>
                                <span class="font-display text-2xl font-bold">{{ rupiah($payNow) }}</span>
                            </div>
                            <div class="mt-1 flex items-baseline justify-between gap-3 text-xs text-mist">
                                <span>Pelunasan nanti</span>
                                <span class="font-bold">
                                    {{ $shippingFallback ? rupiah($remainingLater).' + ongkir' : rupiah($remainingLater) }}
                                </span>
                            </div>
                        </div>
                    @endif

                    <x-button type="submit" wire:loading.attr="disabled" wire:target="placeOrder" class="hidden w-full lg:inline-flex">
                        <span wire:loading.remove wire:target="placeOrder">
                            Buat Pesanan · {{ rupiah($payNow) }}
                        </span>
                        <span wire:loading wire:target="placeOrder">Memproses…</span>
                    </x-button>
                </div>
            </aside>

            {{-- Sticky Bar Mobile --}}
            <div class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-white px-4 py-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] lg:hidden">
                <div class="mx-auto flex max-w-lg items-center justify-between gap-4">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-muted">
                            {{ $isPreorder ? "Bayar sekarang (DP {$dpPercent}%)" : 'Total bayar' }}
                        </p>
                        <p class="font-display text-xl font-bold text-burgundy">
                            {{ rupiah($payNow) }}
                        </p>
                    </div>

                    <x-button type="submit" wire:loading.attr="disabled" wire:target="placeOrder" class="shrink-0 px-6">
                        <span wire:loading.remove wire:target="placeOrder">Buat Pesanan</span>
                        <span wire:loading wire:target="placeOrder">Memproses…</span>
                    </x-button>
                </div>
            </div>
        </form>
    </div>
</section>

