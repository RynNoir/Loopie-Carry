<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="space-y-1">
            <a href="{{ route('admin.orders.index') }}" class="inline-flex items-center gap-1.5 text-sm font-bold text-burgundy hover:underline">
                <x-icon name="arrow_back" :size="18" />
                Kembali ke Daftar Pesanan
            </a>
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="heading h2 code">#{{ $order->code }}</h2>
                <x-type-label :type="$order->type" />
                <x-status-badge :status="$order->status" />
            </div>
            <p class="text-sm text-muted">
                Dibuat {{ $order->created_at?->translatedFormat('j F Y, H.i') }} WIB
            </p>
        </div>

        @if ($waUpdateUrl)
            <x-button :variant="$statusJustChanged ? 'primary' : 'secondary'" size="sm" :href="$waUpdateUrl" target="_blank" rel="noopener">
                Kirim Update via WA
            </x-button>
        @endif
    </div>

    @if ($statusJustChanged && $waUpdateUrl)
        <div class="info-banner flex-col items-start gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="space-y-1">
                <p class="font-bold text-burgundy">Status pesanan diperbarui ke "{{ $order->status->label() }}".</p>
                <p class="text-xs font-normal text-ink whitespace-pre-line">{{ $waUpdateMessage }}</p>
            </div>
            <x-button size="sm" :href="$waUpdateUrl" target="_blank" rel="noopener" class="shrink-0">
                Kirim Update via WA
            </x-button>
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
        {{-- Kolom Kiri: Item Pesanan, Ringkasan Biaya, Pembayaran, & Foto Hasil --}}
        <div class="space-y-6">
            <x-card title="Item Pesanan" class="space-y-4">
                <ul class="divide-y divide-line-soft">
                    @foreach ($order->items as $item)
                        <li wire:key="order-item-{{ $item->id }}" class="flex flex-col gap-2 py-3 first:pt-0 last:pb-0 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0 space-y-1">
                                <p class="font-bold text-ink">{{ $item->product_name }}</p>
                                @if (is_array($item->selected_options) && $item->selected_options !== [])
                                    <p class="text-sm text-muted">
                                        {{ collect($item->selected_options)->map(fn ($opt) => ($opt['option'] ?? $opt['name'] ?? '').': '.($opt['value'] ?? ''))->filter()->implode(' · ') }}
                                    </p>
                                @endif
                                <p class="text-sm text-muted">{{ $item->qty }} × {{ rupiah($item->unit_price) }}</p>
                            </div>
                            <x-price :amount="$item->line_total" class="shrink-0" />
                        </li>
                    @endforeach
                </ul>

                <div class="space-y-2 border-t border-line pt-4 text-sm">
                    <div class="flex justify-between gap-4">
                        <span class="text-muted">Subtotal produk</span>
                        <span class="font-bold text-ink">{{ rupiah($order->subtotal) }}</span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-muted">
                            Ongkos kirim
                            @if ($order->courier)
                                ({{ strtoupper($order->courier) }} {{ $order->courier_service }})
                            @endif
                        </span>
                        <span class="font-bold text-ink">
                            {{ $order->shipping_cost !== null ? rupiah($order->shipping_cost) : 'Belum dihitung / konfirmasi admin' }}
                        </span>
                    </div>
                    <div class="flex justify-between gap-4 border-t border-line-soft pt-2 text-base">
                        <span class="font-bold text-burgundy">Total pesanan</span>
                        <x-price :amount="$order->total" />
                    </div>
                    @if ($order->type->usesDownPayment())
                        <div class="flex justify-between gap-4 text-xs text-muted">
                            <span>DP ({{ rupiah($order->dp_amount) }}) · Sisa pelunasan</span>
                            <span class="font-bold text-ink">{{ rupiah($order->remaining_amount) }}</span>
                        </div>
                    @endif
                </div>
            </x-card>

            @if ($order->type->usesDownPayment() || $order->result_photo_path)
                <x-card title="Foto Hasil Rajutan" class="space-y-4">
                    @if ($resultPhotoUrl)
                        <img src="{{ $resultPhotoUrl }}" alt="Foto hasil pesanan #{{ $order->code }}" class="max-h-80 w-full rounded-input border border-line bg-canvas object-contain">
                    @else
                        <p class="text-sm text-muted">Foto hasil belum diunggah. Unggah saat produksi selesai untuk membuat tagihan pelunasan.</p>
                    @endif
                </x-card>
            @endif

            <x-card title="Riwayat Pembayaran" class="space-y-4">
                @if ($order->payments->isEmpty())
                    <p class="text-sm text-muted">Belum ada catatan pembayaran.</p>
                @else
                    <ul class="divide-y divide-line-soft">
                        @foreach ($order->payments as $payment)
                            <li wire:key="payment-{{ $payment->id }}" class="flex flex-col gap-2 py-3 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-bold text-ink">{{ $payment->kind->label() }}</span>
                                        <x-status-badge :status="$payment->status" />
                                        <span class="text-xs uppercase text-muted">{{ $payment->method }}</span>
                                    </div>
                                    <p class="text-xs text-muted">
                                        @if ($payment->paid_at)
                                            Dibayar {{ $payment->paid_at->translatedFormat('j M Y, H.i') }} WIB
                                        @elseif ($payment->expires_at)
                                            Batas bayar {{ $payment->expires_at->translatedFormat('j M Y, H.i') }} WIB
                                        @endif
                                    </p>
                                    @if ($payment->reject_reason)
                                        <p class="text-xs text-danger-fg">Catatan: {{ $payment->reject_reason }}</p>
                                    @endif
                                </div>
                                <x-price :amount="$payment->amount" />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        </div>

        {{-- Kolom Kanan: Aksi Admin, Timeline Status, & Info Pembeli --}}
        <div class="space-y-6">
            <x-card title="Proses Pesanan" class="space-y-5">
                @if ($order->status->isFinal())
                    <div class="info-banner">
                        <x-icon name="{{ $order->status === \App\Enums\OrderStatus::Selesai ? 'check_circle' : 'info' }}" />
                        <span>Pesanan berada pada status akhir ({{ $order->status->label() }}).</span>
                    </div>
                @endif

                @if ($canVerifyPayment && $activePayment)
                    <div class="space-y-3 rounded-input border border-line bg-canvas p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-sm font-bold text-burgundy">
                                Verifikasi {{ $activePayment->kind->label() }} ({{ rupiah($activePayment->amount) }})
                            </p>
                            <x-status-badge :status="$activePayment->status" />
                        </div>

                        @if ($activePayment->proof_path)
                            <div class="rounded-input border border-line bg-white p-2">
                                <img
                                    src="{{ route('admin.payments.proof', $activePayment) }}"
                                    alt="Bukti pembayaran #{{ $order->code }}"
                                    class="mx-auto max-h-56 w-auto rounded-input object-contain"
                                >
                            </div>
                        @else
                            <p class="text-xs text-muted">Pembeli belum mengunggah foto bukti transfer.</p>
                        @endif

                        <div class="flex flex-wrap gap-2">
                            <x-button
                                size="sm"
                                icon="check_circle"
                                wire:click="approvePayment({{ $activePayment->id }})"
                                wire:confirm="Terima pembayaran {{ $activePayment->kind->label() }} sebesar {{ rupiah($activePayment->amount) }}?"
                                class="flex-1"
                            >
                                Terima
                            </x-button>
                            <x-button
                                variant="danger"
                                size="sm"
                                icon="cancel"
                                wire:click="$set('showRejectPaymentForm', true)"
                                class="flex-1"
                            >
                                Tolak
                            </x-button>
                        </div>

                        @if ($showRejectPaymentForm)
                            <div class="space-y-3 rounded-input border border-danger-fg/30 bg-danger-bg/30 p-3">
                                <x-input
                                    name="paymentRejectReason"
                                    label="Alasan Penolakan"
                                    placeholder="Mis. nominal kurang atau bukti tidak jelas"
                                    wire:model="paymentRejectReason"
                                    class="[&_.input]:bg-white"
                                />
                                <div class="flex gap-2">
                                    <x-button variant="secondary" size="sm" wire:click="$set('showRejectPaymentForm', false)" class="flex-1">Batal</x-button>
                                    <x-button variant="danger" size="sm" wire:click="rejectPayment({{ $activePayment->id }})" class="flex-1">Konfirmasi Tolak</x-button>
                                </div>
                            </div>
                        @endif

                        <a href="{{ route('admin.payments.index') }}" class="block text-center text-xs font-bold text-burgundy hover:underline">
                            Kelola semua bukti di menu Pembayaran →
                        </a>
                    </div>
                @endif

                @if ($order->status === \App\Enums\OrderStatus::DpDibayar)
                    <x-button icon="autorenew" wire:click="startProduction" class="w-full">
                        Mulai Produksi
                    </x-button>
                @endif

                @if ($order->status === \App\Enums\OrderStatus::Diproduksi && $order->type->usesDownPayment())
                    <form wire:submit="uploadResultPhoto" class="space-y-4 rounded-input border border-line bg-canvas p-4">
                        <h3 class="text-sm font-bold text-burgundy">Unggah Foto Hasil &amp; Buat Tagihan Pelunasan</h3>

                        @if ($order->type === \App\Enums\ProductType::Custom)
                            <div class="space-y-3">
                                <div class="flex flex-col gap-2 sm:flex-row sm:items-end">
                                    <x-input
                                        name="actual_weight_gram"
                                        label="Berat Aktual Produk (Gram)"
                                        type="number"
                                        min="1"
                                        inputmode="numeric"
                                        placeholder="Mis. 450"
                                        wire:model="actual_weight_gram"
                                        class="flex-1 [&_.input]:bg-white"
                                    />
                                    <x-button variant="secondary" size="sm" wire:click="recalculateShipping" class="sm:mb-1">
                                        Hitung Ulang Ongkir
                                    </x-button>
                                </div>

                                @if ($shippingPreviewNote)
                                    <p class="text-xs font-bold text-burgundy">{{ $shippingPreviewNote }}</p>
                                @endif
                            </div>
                        @endif

                        @if ($order->type === \App\Enums\ProductType::Custom || $order->shipping_cost === null)
                            <x-input
                                name="shipping_cost"
                                label="Ongkos Kirim (Rp)"
                                type="number"
                                min="0"
                                inputmode="numeric"
                                placeholder="Mis. 16000"
                                wire:model="shipping_cost"
                                class="[&_.input]:bg-white"
                                hint="{{ $order->shipping_cost === null ? 'Wajib diisi karena ongkir belum dihitung saat checkout.' : 'Otomatis diperbarui saat hitung ulang ongkir, atau sesuaikan manual bila perlu.' }}"
                            />
                        @endif

                        <div>
                            <label for="resultPhoto" class="flex min-h-32 cursor-pointer flex-col items-center justify-center gap-2 rounded-input border border-dashed border-line bg-white p-4 text-center transition hover:border-burgundy">
                                <x-icon name="add_photo_alternate" :size="28" class="text-burgundy" />
                                <span class="text-sm font-bold text-burgundy">Pilih foto hasil rajutan (JPG/PNG/WebP)</span>
                                <span class="text-xs text-muted">Maksimal 5 MB</span>
                                <input id="resultPhoto" type="file" accept="image/jpeg,image/png,image/webp" wire:model="resultPhoto" class="sr-only">
                            </label>
                            <div wire:loading wire:target="resultPhoto" class="mt-2 text-xs font-bold text-burgundy">Mengunggah pratinjau foto…</div>
                            @error('resultPhoto')
                                <p role="alert" class="mt-2 text-sm text-danger-fg">{{ $message }}</p>
                            @enderror
                        </div>

                        <x-button type="submit" icon="upload" class="w-full" wire:loading.attr="disabled">
                            Unggah Foto Hasil &amp; Tagih Pelunasan
                        </x-button>
                    </form>
                @endif

                @if ($order->status === \App\Enums\OrderStatus::FotoHasilDikirim)
                    <x-button icon="payments" wire:click="requestRemainingPayment" class="w-full">
                        Kirim Tagihan Pelunasan
                    </x-button>
                @endif

                @if ($order->status === \App\Enums\OrderStatus::Lunas)
                    <x-button icon="package_2" wire:click="markPacked" class="w-full">
                        Tandai Dikemas
                    </x-button>
                @endif

                @if ($order->status === \App\Enums\OrderStatus::Dikemas)
                    <form wire:submit="shipOrder" class="space-y-4 rounded-input border border-line bg-canvas p-4">
                        <h3 class="text-sm font-bold text-burgundy">Input Kurir &amp; Nomor Resi</h3>
                        <x-input
                            name="courier"
                            label="Kurir"
                            placeholder="jne / jnt / sicepat / pos"
                            wire:model="courier"
                            class="[&_.input]:bg-white"
                        />
                        <x-input
                            name="courier_service"
                            label="Layanan (opsional)"
                            placeholder="REG / EZ"
                            wire:model="courier_service"
                            class="[&_.input]:bg-white"
                        />
                        <x-input
                            name="tracking_number"
                            label="Nomor Resi"
                            placeholder="Masukkan nomor resi pengiriman"
                            wire:model="tracking_number"
                            class="[&_.input]:bg-white"
                        />
                        <x-button type="submit" icon="local_shipping" class="w-full" wire:loading.attr="disabled">
                            Simpan Resi &amp; Tandai Dikirim
                        </x-button>
                    </form>
                @endif

                @if ($order->status === \App\Enums\OrderStatus::Dikirim)
                    <x-button icon="check_circle" wire:click="markCompleted" wire:confirm="Tandai pesanan #{{ $order->code }} sudah diterima dan selesai?" class="w-full">
                        Tandai Selesai
                    </x-button>
                @endif

                @if ($order->status->canTransitionTo(\App\Enums\OrderStatus::Dibatalkan))
                    <div class="border-t border-line-soft pt-4">
                        @if (! $showCancelForm)
                            <x-button variant="danger" size="sm" wire:click="$set('showCancelForm', true)" class="w-full">
                                Batalkan Pesanan
                            </x-button>
                        @else
                            <div class="space-y-3 rounded-input border border-danger-fg/30 bg-danger-bg/30 p-4">
                                <x-input
                                    name="cancel_reason"
                                    label="Alasan pembatalan (opsional)"
                                    placeholder="Mis. pembeli membatalkan sebelum produksi"
                                    wire:model="cancel_reason"
                                    class="[&_.input]:bg-white"
                                />
                                <div class="flex flex-wrap gap-2">
                                    <x-button variant="secondary" size="sm" wire:click="$set('showCancelForm', false)" class="flex-1">Tutup</x-button>
                                    <x-button
                                        variant="danger"
                                        size="sm"
                                        wire:click="cancelOrder"
                                        wire:confirm="Batalkan pesanan #{{ $order->code }}? Aksi ini tidak dapat dibatalkan."
                                        class="flex-1"
                                    >
                                        Konfirmasi Batal
                                    </x-button>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif
            </x-card>

            <x-card title="Timeline Status">
                <ol class="space-y-3">
                    @foreach ($timeline as $step)
                        <li class="flex items-center gap-3">
                            <span @class([
                                'size-3 shrink-0 rounded-full',
                                'bg-burgundy' => $step['state'] === 'done',
                                'bg-burgundy ring-4 ring-mist' => $step['state'] === 'active',
                                'bg-line' => $step['state'] === 'upcoming',
                            ])></span>
                            <span @class([
                                'text-sm',
                                'font-bold text-burgundy' => $step['state'] === 'active',
                                'font-medium text-ink' => $step['state'] === 'done',
                                'text-muted' => $step['state'] === 'upcoming',
                            ])>
                                {{ $step['label'] }}
                            </span>
                        </li>
                    @endforeach
                </ol>
            </x-card>

            <x-card title="Pembeli &amp; Pengiriman" class="space-y-3 text-sm">
                <div>
                    <p class="text-xs font-bold uppercase text-muted">Pembeli</p>
                    <p class="font-bold text-ink">{{ $order->guest_name }}</p>
                    <p class="text-muted">{{ $order->guest_phone }}@if ($order->guest_email) · {{ $order->guest_email }}@endif</p>
                </div>

                @if (is_array($order->shipping_address) && $order->shipping_address !== [])
                    <div>
                        <p class="text-xs font-bold uppercase text-muted">Alamat Pengiriman</p>
                        <p class="text-ink">{{ $order->shipping_address['address'] ?? '-' }}</p>
                        <p class="text-muted">
                            {{ $order->shipping_address['destination_label'] ?? '' }}
                            @if (! empty($order->shipping_address['postal_code']))
                                · {{ $order->shipping_address['postal_code'] }}
                            @endif
                        </p>
                    </div>
                @endif

                @if ($order->tracking_number)
                    <div x-data="{ copied: false }" class="rounded-input border border-line bg-canvas p-3">
                        <p class="text-xs font-bold uppercase text-muted">Kurir &amp; Nomor Resi</p>
                        <div class="mt-1 flex items-center justify-between gap-2">
                            <div>
                                <p class="font-bold uppercase text-ink">{{ $order->courier }} {{ $order->courier_service }}</p>
                                <p class="code text-burgundy">{{ $order->tracking_number }}</p>
                            </div>
                            <button
                                type="button"
                                data-tracking="{{ $order->tracking_number }}"
                                x-on:click="navigator.clipboard?.writeText($el.dataset.tracking); copied = true; setTimeout(() => copied = false, 2000)"
                                class="icon-btn text-burgundy"
                                aria-label="Salin nomor resi"
                            >
                                <x-icon name="content_copy" :size="20" />
                            </button>
                        </div>
                        <p x-show="copied" x-cloak class="mt-1 text-xs font-bold text-ready-fg">Nomor resi disalin.</p>
                    </div>
                @endif

                @if ($order->notes)
                    <div>
                        <p class="text-xs font-bold uppercase text-muted">Catatan</p>
                        <p class="whitespace-pre-line text-ink">{{ $order->notes }}</p>
                    </div>
                @endif
            </x-card>
        </div>
    </div>
</div>
