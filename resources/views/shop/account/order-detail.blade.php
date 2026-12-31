<section class="bg-canvas py-6 sm:py-10 lg:py-12">
    <div class="container-page max-w-4xl space-y-6">
        <div class="hidden items-baseline justify-between gap-4 lg:flex">
            <div>
                <span class="code text-muted">#{{ $order->code }}</span>
                <h1 class="heading h1 mt-1">Detail Pesanan</h1>
            </div>
            <a href="{{ route('account.orders') }}" class="link text-sm">Kembali ke Pesanan Saya</a>
        </div>

        <h1 class="sr-only lg:hidden">Pesanan #{{ $order->code }}</h1>

        <div class="card p-5 sm:p-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-muted">Kode Pesanan</p>
                <div class="mt-1 flex flex-wrap items-center gap-2.5">
                    <span class="code text-lg font-bold text-burgundy">#{{ $order->code }}</span>
                    <x-type-label :type="$order->type" />
                </div>
                <p class="mt-1 text-xs text-muted">
                    Dibuat pada {{ $order->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') }} WIB
                </p>
            </div>

            <x-status-badge :status="$order->status" />
        </div>

        <div class="grid gap-6 lg:grid-cols-12 lg:items-start">
            {{-- Kolom Kiri: Timeline, Foto Hasil, Item --}}
            <div class="space-y-6 lg:col-span-7">
                <div class="card p-5 sm:p-6 space-y-5">
                    <h2 class="heading h3">Timeline Status</h2>

                    <ol class="space-y-0">
                        @foreach ($presented['timeline'] as $step)
                            <li class="relative flex gap-4 pb-6 last:pb-0">
                                @unless ($loop->last)
                                    <span aria-hidden="true" @class([
                                        'absolute left-[11px] top-6 bottom-0 w-0.5',
                                        'bg-burgundy' => $step['state'] === 'done',
                                        'bg-line' => $step['state'] !== 'done',
                                    ])></span>
                                @endunless

                                <span aria-hidden="true" @class([
                                    'relative z-10 mt-0.5 inline-flex size-6 shrink-0 items-center justify-center rounded-full',
                                    'bg-burgundy text-white' => $step['state'] === 'done',
                                    'bg-burgundy text-white ring-4 ring-mist' => $step['state'] === 'current',
                                    'bg-danger-fg text-white ring-4 ring-danger-bg' => $step['state'] === 'danger',
                                    'border-2 border-line bg-surface' => $step['state'] === 'upcoming',
                                ])>
                                    @if ($step['state'] === 'done')
                                        <x-icon name="check" :size="14" />
                                    @elseif ($step['state'] === 'current')
                                        <span class="size-2 rounded-full bg-white"></span>
                                    @elseif ($step['state'] === 'danger')
                                        <x-icon name="close" :size="14" />
                                    @endif
                                </span>

                                <div class="min-w-0 flex-1">
                                    <p @class([
                                        'text-sm font-bold',
                                        'text-burgundy' => $step['state'] === 'current',
                                        'text-danger-fg' => $step['state'] === 'danger',
                                        'text-ink' => $step['state'] === 'done',
                                        'text-muted' => $step['state'] === 'upcoming',
                                    ])>
                                        {{ $step['label'] }}
                                    </p>
                                    <p class="mt-0.5 text-xs text-muted">{{ $step['description'] }}</p>
                                    @if ($step['timestamp'])
                                        <p class="mt-1 text-xs font-medium text-ink">{{ $step['timestamp'] }}</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>

                @if ($presented['result_photo_url'])
                    <div class="card p-5 sm:p-6 space-y-4">
                        <h2 class="heading h3">Foto Hasil Rajutan</h2>
                        <div class="overflow-hidden rounded-input border border-line bg-mist">
                            <img src="{{ $presented['result_photo_url'] }}"
                                alt="Foto hasil pesanan {{ $order->code }}"
                                class="max-h-96 w-full object-cover">
                        </div>
                    </div>
                @endif

                <div class="card p-5 sm:p-6 space-y-4">
                    <h2 class="heading h3">Item Pesanan</h2>

                    <ul class="divide-y divide-line-soft">
                        @foreach ($order->items as $item)
                            <li class="flex items-start justify-between gap-3 py-3 first:pt-0 last:pb-0 text-sm">
                                <div class="min-w-0">
                                    <p class="font-bold text-ink">{{ $item->product_name }} × {{ $item->qty }}</p>
                                    @if (! empty($item->selected_options))
                                        <p class="text-xs text-muted">
                                            {{ collect($item->selected_options)->pluck('value')->implode(' · ') }}
                                        </p>
                                    @endif
                                </div>
                                <span class="shrink-0 font-bold text-ink">{{ rupiah($item->line_total) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            {{-- Kolom Kanan: Pembayaran, Alamat, Pengiriman --}}
            <div class="space-y-6 lg:col-span-5">
                <div class="card p-5 sm:p-6 space-y-4">
                    <h2 class="heading h3 inline-flex items-center gap-2">
                        <x-icon name="payments" :size="20" class="text-burgundy" />
                        Pembayaran
                    </h2>

                    <div class="space-y-2 rounded-input border border-line bg-canvas p-4 text-sm">
                        <div class="flex justify-between gap-2 text-muted">
                            <span>Subtotal produk</span>
                            <span class="font-bold text-ink">{{ rupiah($order->subtotal) }}</span>
                        </div>
                        <div class="flex justify-between gap-2 text-muted">
                            <span>Ongkos kirim</span>
                            <span class="font-bold text-ink">
                                {{ $order->shipping_cost !== null ? rupiah($order->shipping_cost) : 'Dikonfirmasi admin' }}
                            </span>
                        </div>
                        <div class="flex justify-between gap-2 border-t border-line-soft pt-2 text-ink">
                            <span class="font-bold">Total pesanan</span>
                            <span class="font-bold text-burgundy">
                                {{ $order->shipping_cost !== null ? rupiah($order->total) : rupiah($order->subtotal).' + ongkir' }}
                            </span>
                        </div>
                    </div>

                    @if ($order->payments->isNotEmpty())
                        <div class="space-y-2.5">
                            @foreach ($order->payments as $payment)
                                <div class="rounded-input border border-line-soft p-3.5 text-sm space-y-1.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-ink">{{ $payment->kind->label() }}</span>
                                        <x-status-badge :status="$payment->status" />
                                    </div>
                                    <div class="flex items-center justify-between gap-2 text-xs text-muted">
                                        <span>Nominal</span>
                                        <span class="font-bold text-burgundy">{{ rupiah($payment->amount) }}</span>
                                    </div>
                                    @if ($payment->status === \App\Enums\PaymentStatus::Rejected && $payment->reject_reason)
                                        <p class="text-xs font-medium text-danger-fg">Alasan ditolak: {{ $payment->reject_reason }}</p>
                                    @elseif ($payment->expires_at && in_array($payment->status, [\App\Enums\PaymentStatus::Pending, \App\Enums\PaymentStatus::Rejected], true))
                                        <p class="text-xs text-muted">
                                            Batas bayar: {{ $payment->expires_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') }} WIB
                                        </p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if ($presented['can_pay'] && Route::has('payment.show'))
                        <x-button :href="route('payment.show', $order->code)" icon="upload" class="w-full">
                            {{ $presented['pay_button_label'] }}
                        </x-button>
                    @endif
                </div>

                <div class="card p-5 sm:p-6 space-y-4">
                    <h2 class="heading h3 inline-flex items-center gap-2">
                        <x-icon name="local_shipping" :size="20" class="text-burgundy" />
                        Pengiriman
                    </h2>

                    <div class="space-y-2.5 text-sm">
                        @if ($order->shipping_address)
                            <div class="rounded-input border border-line bg-canvas p-3.5 text-xs space-y-0.5">
                                <p class="font-bold text-ink">
                                    {{ $order->shipping_address['recipient'] ?? $order->guest_name }} · {{ $order->shipping_address['phone'] ?? $order->guest_phone }}
                                </p>
                                <p class="text-muted">{{ $order->shipping_address['address'] ?? '' }}</p>
                                @if (! empty($order->shipping_address['destination_label']))
                                    <p class="text-burgundy font-medium">
                                        {{ $order->shipping_address['destination_label'] }}
                                        @if (! empty($order->shipping_address['postal_code']))
                                            · {{ $order->shipping_address['postal_code'] }}
                                        @endif
                                    </p>
                                @endif
                            </div>
                        @endif

                        <div class="flex items-center justify-between gap-3">
                            <span class="text-muted">Kurir</span>
                            <span class="font-bold text-ink">
                                {{ $order->courier ? strtoupper($order->courier).' '.$order->courier_service : 'Dikonfirmasi admin' }}
                            </span>
                        </div>

                        @if ($order->tracking_number)
                            <div class="rounded-input border border-line bg-canvas p-3.5"
                                x-data="{
                                    copied: false,
                                    copyResi() {
                                        navigator.clipboard?.writeText(@js($order->tracking_number));
                                        this.copied = true;
                                        setTimeout(() => this.copied = false, 2000);
                                    }
                                }">
                                <p class="text-xs font-bold uppercase tracking-wider text-muted">Nomor Resi</p>
                                <div class="mt-1.5 flex items-center justify-between gap-2">
                                    <span class="code font-bold text-burgundy break-all">{{ $order->tracking_number }}</span>
                                    <button type="button" x-on:click="copyResi" class="btn btn-soft btn-sm shrink-0">
                                        <x-icon name="content_copy" :size="16" />
                                        <span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span>
                                    </button>
                                </div>
                            </div>
                        @endif
                    </div>

                    <x-wa-button class="w-full" :message="'Halo Loopie Carry, saya ingin menanyakan pesanan #' . $order->code . '.'">
                        Tanya Admin via WA
                    </x-wa-button>
                </div>
            </div>
        </div>
    </div>
</section>
