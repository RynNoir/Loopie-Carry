<section @class(['bg-canvas py-6 sm:py-10 lg:py-12', 'pb-32 lg:pb-14' => $showCheckout])>
    <div class="container-page max-w-4xl space-y-6">
        <div class="hidden items-baseline justify-between gap-4 lg:flex">
            <div>
                <span class="code text-muted">#REQ-{{ $customReq->id }}</span>
                <h1 class="heading h1 mt-1">Detail & Penawaran Custom</h1>
            </div>
            <a href="{{ route('custom') }}" class="link text-sm">Kembali ke Pesan Custom</a>
        </div>

        <h1 class="sr-only lg:hidden">Request #REQ-{{ $customReq->id }}</h1>

        {{-- Ringkasan Status & Progress --}}
        <div class="card p-5 sm:p-6 space-y-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <span class="code text-muted">#REQ-{{ $customReq->id }} · {{ $customReq->created_at?->translatedFormat('d M Y, H.i') }} WIB</span>
                    <h2 class="heading h3 mt-1">{{ $customReq->category?->name ?? 'Pesanan Custom' }}</h2>
                </div>
                <x-status-badge :status="$customReq->status" />
            </div>

            @include('shop.partials.custom-progress', ['customReq' => $customReq])

            @if ($customReq->status === \App\Enums\CustomRequestStatus::Diajukan || $customReq->status === \App\Enums\CustomRequestStatus::Ditinjau)
                <x-info-banner icon="schedule">
                    Permintaanmu sedang kami cek. Admin akan mengirimkan penawaran harga dalam 1x24 jam.
                </x-info-banner>
            @elseif ($customReq->status === \App\Enums\CustomRequestStatus::Ditolak)
                <div role="alert" class="rounded-input border border-danger-fg/30 bg-danger-bg/50 px-5 py-4 text-sm text-danger-fg">
                    <p class="font-bold">Maaf, request custom ini belum dapat kami kerjakan.</p>
                    @if ($customReq->admin_note)
                        <p class="mt-1">Catatan admin: {{ $customReq->admin_note }}</p>
                    @endif
                </div>
            @elseif ($customReq->status === \App\Enums\CustomRequestStatus::Disetujui && $orderSuccessUrl)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-input border border-ready-fg/30 bg-ready-bg/40 px-5 py-4">
                    <div>
                        <p class="font-bold text-ready-fg">Penawaran sudah disetujui dan menjadi pesanan #{{ $customReq->order->code }}.</p>
                        <p class="text-xs text-ink sm:text-sm">Lanjutkan pembayaran DP agar pesananmu mulai dikerjakan.</p>
                    </div>
                    <x-button size="sm" :href="$orderSuccessUrl">Lihat Instruksi Bayar</x-button>
                </div>
            @endif

            {{-- Detail Permintaan --}}
            <div class="grid gap-4 rounded-input border border-line bg-canvas p-4 text-sm sm:grid-cols-2">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-muted">Pemesan</p>
                    <p class="mt-0.5 font-bold text-ink">{{ $customReq->guest_name }} · {{ $customReq->phone }}</p>
                </div>
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-muted">Warna & Ukuran</p>
                    <p class="mt-0.5 font-bold text-ink">
                        {{ $customReq->colors ?: '-' }} · {{ $customReq->size_note ?: '-' }}
                    </p>
                </div>
                @if ($customReq->needed_by)
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-muted">Tanggal Dibutuhkan</p>
                        <p class="mt-0.5 font-bold text-ink">{{ $customReq->needed_by->translatedFormat('d M Y') }}</p>
                    </div>
                @endif
                <div class="sm:col-span-2">
                    <p class="text-xs font-bold uppercase tracking-wider text-muted">Deskripsi Keinginan</p>
                    <p class="mt-0.5 whitespace-pre-line text-ink">{{ $customReq->description }}</p>
                </div>
            </div>

            @if ($customReq->images->isNotEmpty())
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-muted">Foto Referensi</p>
                    <div class="mt-2 flex flex-wrap gap-3">
                        @foreach ($customReq->images as $index => $image)
                            <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->path) }}" target="_blank" rel="noopener"
                                class="size-24 overflow-hidden rounded-[12px] border border-line bg-mist">
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->path) }}"
                                    alt="Referensi custom {{ $index + 1 }}" class="h-full w-full object-cover">
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- Kartu Penawaran Harga dari Admin --}}
        @if ($customReq->offered_price)
            <div class="card p-5 sm:p-6 space-y-4">
                <h2 class="heading h3">Penawaran Harga dari Admin</h2>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="rounded-input border border-line bg-canvas p-4">
                        <p class="text-xs font-bold uppercase tracking-wider text-muted">Estimasi Harga Produk</p>
                        <x-price :amount="$customReq->offered_price" large class="mt-1 block" />
                        @if ($customReq->offered_weight_gram)
                            <p class="mt-1 text-xs text-muted">Estimasi berat: {{ $customReq->offered_weight_gram }} gram</p>
                        @endif
                    </div>

                    <div class="rounded-input bg-burgundy p-4 text-white">
                        <p class="text-xs font-bold uppercase tracking-wider text-mist">Bayar DP Sekarang ({{ $dpPercent }}%)</p>
                        <p class="font-display mt-1 text-2xl font-bold">{{ rupiah($dpAmount) }}</p>
                        <p class="mt-1 text-xs text-mist">Sisa + ongkir dibayar saat foto hasil dikirim</p>
                    </div>
                </div>

                @if ($customReq->admin_note)
                    <div class="rounded-input border border-line bg-mist px-4 py-3 text-sm text-burgundy">
                        <strong>Catatan Admin:</strong> {{ $customReq->admin_note }}
                    </div>
                @endif

                @if ($customReq->status === \App\Enums\CustomRequestStatus::PenawaranDikirim)
                    <div class="flex flex-wrap gap-3 pt-1">
                        <x-wa-button :message="'Halo Loopie Carry, saya mau tanya penawaran custom #REQ-' . $customReq->id . '.'">
                            Tanya Admin
                        </x-wa-button>

                        @unless ($showCheckout)
                            <x-button wire:click="startCheckout" class="flex-1 sm:flex-none">
                                Setujui & Bayar DP
                            </x-button>
                        @endunless

                        <x-button variant="soft" wire:click="cancelRequest" wire:confirm="Batalkan request custom #REQ-{{ $customReq->id }}?">
                            Batalkan
                        </x-button>
                    </div>
                @endif
            </div>
        @endif

        {{-- Form Checkout Khusus Custom (setelah klik Setujui & Bayar DP) --}}
        @if ($showCheckout && $customReq->status === \App\Enums\CustomRequestStatus::PenawaranDikirim)
            <form wire:submit="approveAndCheckout" class="grid gap-6 lg:grid-cols-12 lg:items-start">
                <div class="space-y-6 lg:col-span-7">
                    <div class="card p-5 sm:p-6 space-y-4">
                        <h2 class="heading h3">Alamat Pengiriman</h2>

                        @include('shop.partials.saved-addresses', [
                            'savedAddresses' => $savedAddresses,
                            'selectedAddressId' => $selectedAddressId,
                        ])

                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-input name="guestName" label="Nama Penerima" wire:model="guestName" required />
                            <x-input name="guestPhone" label="Nomor WhatsApp / HP" type="tel" wire:model="guestPhone" required />
                        </div>

                        <x-input name="guestEmail" label="Email (Opsional)" type="email" wire:model="guestEmail" placeholder="nama@email.com" />

                        <div>
                            <label for="customDestinationSearch" class="label">Kecamatan / Kota Tujuan</label>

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
                                <input id="customDestinationSearch"
                                    type="text"
                                    wire:model.live.debounce.350ms="destinationSearch"
                                    placeholder="Ketik kecamatan atau kota (min. 2 huruf)"
                                    autocomplete="off"
                                    @class(['input', 'input-error' => $errors->has('destinationId')]) />

                                @if ($destinationSearched)
                                    <div class="mt-2 max-h-60 overflow-y-auto rounded-input border border-line bg-white shadow-[var(--shadow-float)]">
                                        @forelse ($destinationResults as $index => $dest)
                                            <button type="button"
                                                wire:key="custom-dest-{{ $dest['id'] }}-{{ $index }}"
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

                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-input name="postalCode" label="Kode Pos (Opsional)" inputmode="numeric" wire:model="postalCode" />
                            <x-input name="notes" label="Catatan Tambahan (Opsional)" wire:model="notes" />
                        </div>

                        @auth
                            @if ($selectedAddressId === null)
                                <label for="customSaveNewAddress" class="flex items-center gap-3 cursor-pointer pt-1">
                                    <input id="customSaveNewAddress" type="checkbox" wire:model="saveNewAddress" class="checkbox">
                                    <span class="text-sm text-ink">Simpan alamat ini ke buku alamat saya</span>
                                </label>
                            @endif
                        @endauth
                    </div>

                    <div class="card p-5 sm:p-6 space-y-4">
                        <h2 class="heading h3">Pilih Pengiriman</h2>

                        @if ($destinationId === '')
                            <p class="rounded-input border border-line bg-canvas px-4 py-3 text-sm text-muted">
                                Pilih kecamatan atau kota tujuan terlebih dahulu untuk melihat perkiraan ongkir.
                            </p>
                        @elseif ($shippingFallback)
                            <div role="alert" class="flex items-start gap-3 rounded-input border border-line bg-mist px-4 py-3.5 text-sm font-bold text-burgundy">
                                <x-icon name="warning" :size="20" class="mt-0.5 shrink-0" />
                                <p>{{ $shippingMessage }} Kamu tetap bisa melanjutkan pesanan custom.</p>
                            </div>
                        @else
                            <div class="space-y-3" role="radiogroup" aria-label="Pilih kurir pengiriman">
                                @foreach ($shippingServices as $service)
                                    @php
                                        $key = $this->serviceKey($service);
                                        $isSelected = $selectedShippingKey === $key;
                                    @endphp
                                    <button type="button"
                                        wire:key="custom-courier-{{ $key }}"
                                        wire:click="selectShipping('{{ $key }}')"
                                        role="radio"
                                        aria-checked="{{ $isSelected ? 'true' : 'false' }}"
                                        @class([
                                            'flex min-h-16 w-full items-center justify-between gap-4 rounded-[20px] border px-4 py-3.5 text-left transition',
                                            'border-[1.5px] border-burgundy bg-mist' => $isSelected,
                                            'border-line bg-white hover:border-burgundy' => ! $isSelected,
                                        ])>
                                        <div class="min-w-0">
                                            <p class="font-bold text-ink">{{ strtoupper($service['courier']) }} {{ $service['service'] }}</p>
                                            <p class="text-xs text-muted">{{ $service['description'] ?: $service['courier_name'] }} @if ($service['etd'] !== '') · {{ $service['etd'] }} @endif</p>
                                        </div>
                                        <span class="shrink-0 font-bold text-burgundy">{{ rupiah($service['cost']) }}</span>
                                    </button>
                                @endforeach
                            </div>
                        @endif

                        @error('selectedShippingKey')
                            <p role="alert" class="text-sm text-danger-fg">{{ $message }}</p>
                        @enderror

                        <label for="offerAgreedPolicy" class="flex items-start gap-3 cursor-pointer pt-2">
                            <input id="offerAgreedPolicy" type="checkbox" wire:model="agreedPolicy" class="checkbox mt-0.5">
                            <span class="text-sm text-ink">
                                Saya menyetujui <a href="{{ menu_url('faq') }}" target="_blank" rel="noopener" class="link">Kebijakan Pre-order & Custom</a>.
                            </span>
                        </label>
                        @error('agreedPolicy')
                            <p role="alert" class="text-sm text-danger-fg">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <aside class="lg:sticky lg:top-24 lg:col-span-5">
                    <div class="card p-6 space-y-4">
                        <h2 class="heading h3">Ringkasan Custom</h2>

                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between text-muted">
                                <span>Harga penawaran</span>
                                <span class="font-bold text-ink">{{ rupiah($customReq->offered_price) }}</span>
                            </div>
                            <div class="flex justify-between text-muted">
                                <span>Estimasi ongkir</span>
                                <span class="font-bold text-ink">
                                    @if ($shippingFallback)
                                        Dikonfirmasi admin
                                    @elseif ($shippingCost !== null)
                                        {{ rupiah($shippingCost) }}
                                    @else
                                        Pilih tujuan
                                    @endif
                                </span>
                            </div>
                        </div>

                        <div class="rounded-input bg-burgundy p-4 text-white">
                            <div class="flex items-baseline justify-between gap-3">
                                <span class="text-sm font-bold">Bayar sekarang (DP {{ $dpPercent }}%)</span>
                                <span class="font-display text-2xl font-bold">{{ rupiah($dpAmount) }}</span>
                            </div>
                            <div class="mt-1 flex items-baseline justify-between gap-3 text-xs text-mist">
                                <span>Pelunasan nanti</span>
                                <span class="font-bold">
                                    {{ $shippingFallback ? rupiah($remainingLater).' + ongkir' : rupiah($remainingLater) }}
                                </span>
                            </div>
                        </div>

                        <x-button type="submit" wire:loading.attr="disabled" wire:target="approveAndCheckout" class="hidden w-full lg:inline-flex">
                            <span wire:loading.remove wire:target="approveAndCheckout">Konfirmasi & Bayar DP · {{ rupiah($dpAmount) }}</span>
                            <span wire:loading wire:target="approveAndCheckout">Memproses…</span>
                        </x-button>
                    </div>
                </aside>

                {{-- Sticky Bar Mobile --}}
                <div class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-white px-4 py-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] lg:hidden">
                    <div class="mx-auto flex max-w-lg items-center justify-between gap-4">
                        <div>
                            <p class="text-xs font-medium text-muted">Bayar sekarang (DP {{ $dpPercent }}%)</p>
                            <p class="font-display text-xl font-bold text-burgundy">{{ rupiah($dpAmount) }}</p>
                        </div>
                        <x-button type="submit" wire:loading.attr="disabled" wire:target="approveAndCheckout" class="shrink-0 px-6">
                            <span wire:loading.remove wire:target="approveAndCheckout">Konfirmasi & Bayar DP</span>
                            <span wire:loading wire:target="approveAndCheckout">Memproses…</span>
                        </x-button>
                    </div>
                </div>
            </form>
        @endif
    </div>
</section>
