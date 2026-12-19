<section class="bg-canvas py-8 sm:py-12">
    <div class="container-page max-w-3xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="overline-text">Pembayaran Manual</p>
                <h1 class="heading h1 mt-1">Pembayaran Pesanan</h1>
            </div>
            <div class="flex items-center gap-2 rounded-input border border-line bg-white px-4 py-2">
                <span class="code font-bold text-burgundy">#{{ $order->code }}</span>
                <x-type-label :type="$order->type" />
                <x-status-badge :status="$order->status" />
            </div>
        </div>

        @if ($order->status === \App\Enums\OrderStatus::Kedaluwarsa || $order->status === \App\Enums\OrderStatus::Dibatalkan)
            <x-card class="space-y-4">
                <div class="flex items-start gap-3 text-danger-fg">
                    <x-icon name="cancel" :size="24" class="mt-0.5 shrink-0" />
                    <div class="space-y-1">
                        <h2 class="heading h3 text-danger-fg">Pesanan {{ $order->status->label() }}</h2>
                        <p class="text-sm text-ink">
                            @if ($order->status === \App\Enums\OrderStatus::Kedaluwarsa)
                                Batas waktu pembayaran untuk pesanan ini telah habis sehingga pesanan otomatis kedaluwarsa.
                            @else
                                Pesanan ini berstatus dibatalkan dan tidak dapat dilanjutkan ke pembayaran.
                            @endif
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-3">
                    <x-button :href="route('catalog')">Lihat Katalog</x-button>
                    <x-wa-button :message="'Halo Loopie Carry, saya ingin menanyakan pesanan #' . $order->code . '.'">
                        Tanya Admin via WA
                    </x-wa-button>
                </div>
            </x-card>
        @elseif (! $canUpload && in_array($order->status, [\App\Enums\OrderStatus::DpDibayar, \App\Enums\OrderStatus::Diproduksi, \App\Enums\OrderStatus::FotoHasilDikirim, \App\Enums\OrderStatus::Lunas, \App\Enums\OrderStatus::Dikemas, \App\Enums\OrderStatus::Dikirim, \App\Enums\OrderStatus::Selesai], true))
            <x-card class="space-y-4">
                <div class="flex items-start gap-3 text-ready-fg">
                    <x-icon name="check_circle" :size="24" fill class="mt-0.5 shrink-0" />
                    <div class="space-y-1">
                        <h2 class="heading h3">Pembayaran Tahap Ini Sudah Diterima</h2>
                        <p class="text-sm text-ink">
                            Status pesanan saat ini: <strong>{{ $order->status->label() }}</strong>. Terima kasih sudah melakukan pembayaran!
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-3">
                    @if (Route::has('tracking'))
                        <x-button :href="route('tracking')" icon="receipt_long">Lacak Pesanan</x-button>
                    @endif
                    <x-button variant="secondary" :href="route('catalog')">Kembali ke Katalog</x-button>
                </div>
            </x-card>
        @elseif ($activePayment)
            {{-- Ringkasan Tagihan & Hitung Mundur --}}
            <x-card class="space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="heading h3">Tagihan {{ $activePayment->kind->label() }}</h2>
                    <x-status-badge :status="$activePayment->status" />
                </div>

                <div class="rounded-input bg-burgundy p-5 text-white space-y-2">
                    <div class="flex flex-wrap items-baseline justify-between gap-3">
                        <span class="text-sm font-bold text-mist">Nominal yang Harus Ditransfer</span>
                        <span class="font-display text-2xl font-bold sm:text-3xl">{{ rupiah($activePayment->amount) }}</span>
                    </div>

                    @if ($activePayment->expires_at)
                        <div
                            x-data="{
                                target: {{ $activePayment->expires_at->timestamp }},
                                text: '',
                                expired: false,
                                tick() {
                                    const diff = this.target - Math.floor(Date.now() / 1000);
                                    if (diff <= 0) {
                                        this.expired = true;
                                        this.text = 'Batas waktu habis';
                                        return;
                                    }
                                    const d = Math.floor(diff / 86400);
                                    const h = Math.floor((diff % 86400) / 3600);
                                    const m = Math.floor((diff % 3600) / 60);
                                    const s = diff % 60;
                                    const pad = (n) => String(n).padStart(2, '0');
                                    this.text = (d > 0 ? d + ' hari ' : '') + pad(h) + ':' + pad(m) + ':' + pad(s);
                                }
                            }"
                            x-init="tick(); setInterval(() => tick(), 1000)"
                            class="flex flex-wrap items-center justify-between gap-2 border-t border-white/15 pt-3 text-xs text-mist sm:text-sm"
                        >
                            <span class="inline-flex items-center gap-1.5">
                                <x-icon name="timer" :size="16" />
                                Batas bayar: {{ $activePayment->expires_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') }} WIB
                            </span>
                            <span class="code font-bold text-white" x-text="text"></span>
                        </div>
                    @endif
                </div>

                @if ($activePayment->status === \App\Enums\PaymentStatus::MenungguVerifikasi)
                    <x-info-banner icon="schedule">
                        Bukti transfer sudah kami terima dan sedang menunggu verifikasi admin. Kamu dapat mengganti foto bukti jika ada kesalahan unggah.
                    </x-info-banner>
                @endif

                @if ($lastRejected && $activePayment->status === \App\Enums\PaymentStatus::Pending)
                    <div class="rounded-input border border-danger-fg/30 bg-danger-bg p-4 text-sm text-danger-fg">
                        <p class="font-bold">Bukti sebelumnya ditolak admin:</p>
                        <p class="mt-1">{{ $lastRejected->reject_reason }}</p>
                        <p class="mt-1 text-xs">Silakan unggah ulang foto bukti transfer yang jelas sebelum batas waktu berakhir.</p>
                    </div>
                @endif

                @if ($banks !== [])
                    <div class="space-y-3">
                        <p class="text-sm font-bold text-ink">Transfer ke Rekening Berikut:</p>
                        <div class="grid gap-3 sm:grid-cols-2">
                            @foreach ($banks as $bank)
                                <div x-data="{ copied: false }" class="flex items-start justify-between gap-3 rounded-input border border-line bg-canvas p-4">
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold uppercase tracking-wider text-burgundy">{{ $bank['bank'] ?? '' }}</p>
                                        <p class="code mt-1 text-base font-bold text-ink">{{ $bank['number'] ?? '' }}</p>
                                        <p class="mt-0.5 text-xs text-muted">a.n. {{ $bank['name'] ?? '' }}</p>
                                        <p x-show="copied" x-cloak class="mt-1 text-xs font-bold text-ready-fg">No. rekening disalin.</p>
                                    </div>
                                    @if (! empty($bank['number']))
                                        <button
                                            type="button"
                                            data-number="{{ $bank['number'] }}"
                                            x-on:click="navigator.clipboard?.writeText($el.dataset.number); copied = true; setTimeout(() => copied = false, 2000)"
                                            class="icon-btn text-burgundy"
                                            aria-label="Salin nomor rekening {{ $bank['bank'] ?? '' }}"
                                        >
                                            <x-icon name="content_copy" :size="20" />
                                        </button>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($qrisUrl)
                    <div class="space-y-2">
                        <p class="text-sm font-bold text-ink">Atau Scan QRIS:</p>
                        <img src="{{ $qrisUrl }}" alt="Kode QRIS Loopie Carry" width="240" height="240"
                            class="size-52 rounded-input border border-line bg-white object-contain p-2">
                    </div>
                @endif
            </x-card>

            @if ($resultPhotoUrl)
                <x-card title="Foto Hasil Rajutan" class="space-y-3">
                    <p class="text-sm text-muted">Pesananmu sudah selesai dirajut! Cek fotonya sebelum melakukan pelunasan.</p>
                    <img src="{{ $resultPhotoUrl }}" alt="Foto hasil pesanan #{{ $order->code }}" class="max-h-80 w-full rounded-input border border-line bg-canvas object-contain">
                </x-card>
            @endif

            {{-- Form Upload Bukti Transfer --}}
            @if ($canUpload)
                <x-card title="Unggah Bukti Transfer">
                    <form wire:submit="submitProof" class="space-y-4">
                        <p class="text-sm text-muted">
                            Bukti transfer disimpan secara privat dan hanya dapat dilihat oleh admin untuk verifikasi.
                        </p>

                        @if ($proofPreviewUrl)
                            <div class="rounded-input border border-line bg-canvas p-4">
                                <img src="{{ $proofPreviewUrl }}" alt="Pratinjau bukti transfer" class="mx-auto max-h-72 w-auto rounded-input object-contain">
                            </div>
                        @endif

                        <div>
                            <label for="proof" class="flex min-h-36 cursor-pointer flex-col items-center justify-center gap-2 rounded-input border border-dashed border-line bg-canvas p-5 text-center transition hover:border-burgundy hover:bg-mist/40">
                                <x-icon name="upload" :size="32" class="text-burgundy" />
                                <span class="text-sm font-bold text-burgundy">Ketuk untuk unggah foto bukti transfer (JPG/PNG/WebP)</span>
                                <span class="text-xs text-muted">Maksimal 5 MB</span>
                                <input id="proof" type="file" accept="image/jpeg,image/png,image/webp" wire:model="proof" class="sr-only">
                            </label>

                            <div wire:loading wire:target="proof" class="mt-2 text-sm font-bold text-burgundy">
                                Memuat pratinjau bukti…
                            </div>

                            @error('proof')
                                <p role="alert" class="mt-2 text-sm text-danger-fg">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex flex-wrap gap-3">
                            <x-button type="submit" icon="upload" class="flex-1 sm:flex-none" wire:loading.attr="disabled">
                                {{ $activePayment->status === \App\Enums\PaymentStatus::MenungguVerifikasi ? 'Perbarui Bukti Transfer' : 'Kirim Bukti Pembayaran' }}
                            </x-button>
                            <x-wa-button :message="'Halo Loopie Carry, saya sudah transfer untuk pesanan #' . $order->code . '.'">
                                Tanya Admin via WA
                            </x-wa-button>
                        </div>
                    </form>
                </x-card>
            @endif
        @endif

        {{-- Ringkasan Item Singkat (tanpa alamat atau no. HP pembeli demi privasi) --}}
        <x-card title="Ringkasan Item" class="space-y-3">
            <ul class="divide-y divide-line-soft text-sm">
                @foreach ($order->items as $item)
                    <li class="flex items-start justify-between gap-4 py-2.5 first:pt-0 last:pb-0">
                        <div>
                            <p class="font-bold text-ink">{{ $item->product_name }} × {{ $item->qty }}</p>
                            @if (! empty($item->selected_options))
                                <p class="text-xs text-muted">{{ collect($item->selected_options)->pluck('value')->implode(' · ') }}</p>
                            @endif
                        </div>
                        <x-price :amount="$item->line_total" class="shrink-0" />
                    </li>
                @endforeach
            </ul>
        </x-card>
    </div>
</section>
