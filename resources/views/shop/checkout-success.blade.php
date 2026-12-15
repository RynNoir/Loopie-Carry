@extends('layouts.shop')

@section('title', 'Pesanan Berhasil Dibuat')
@section('description', 'Ringkasan kode pesanan dan instruksi pembayaran Loopie Carry.')
@section('back', route('home'))

@section('content')
    <section class="bg-canvas py-8 sm:py-12">
        <div class="container-page max-w-3xl space-y-6">
            {{-- Kartu Konfirmasi --}}
            <div class="card p-6 sm:p-8 text-center space-y-4">
                <div class="mx-auto inline-flex size-14 items-center justify-center rounded-full bg-ready-bg text-ready-fg">
                    <x-icon name="check_circle" :size="32" fill />
                </div>

                <div>
                    <p class="overline-text">Pesanan Diterima</p>
                    <h1 class="heading h1 mt-1">Terima Kasih, {{ $order->guest_name }}!</h1>
                    <p class="mt-2 text-sm text-muted sm:text-base">
                        Simpan kode pesanan dan nomor HP Anda untuk memantau status pesanan.
                    </p>
                </div>

                <div class="mx-auto inline-flex flex-wrap items-center justify-center gap-3 rounded-input border border-line bg-canvas px-5 py-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-muted">Kode Pesanan</span>
                    <span class="code text-base font-bold text-burgundy">#{{ $order->code }}</span>
                    <x-status-badge :status="$order->status" />
                </div>
            </div>

            {{-- Instruksi Pembayaran --}}
            @if ($payment)
                <div class="card p-6 sm:p-8 space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="heading h3">Instruksi Pembayaran</h2>
                        <x-badge :color="$payment->kind->color()">{{ $payment->kind->label() }}</x-badge>
                    </div>

                    <div class="rounded-input bg-burgundy p-5 text-white">
                        <div class="flex flex-wrap items-baseline justify-between gap-3">
                            <span class="text-sm font-bold">
                                {{ $order->type->usesDownPayment() ? "Nominal DP ({$dpPercent}%)" : 'Total Pembayaran' }}
                            </span>
                            <span class="font-display text-2xl font-bold sm:text-3xl">{{ rupiah($payment->amount) }}</span>
                        </div>

                        @if ($payment->expires_at)
                            <p class="mt-2 inline-flex items-center gap-1.5 text-xs text-mist sm:text-sm">
                                <x-icon name="timer" :size="16" />
                                Bayar sebelum {{ $payment->expires_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') }} WIB
                            </p>
                        @endif
                    </div>

                    @if ($order->shipping_cost === null)
                        <x-info-banner icon="info">
                            Ongkir akan dikonfirmasi admin. Jika pesananmu Pre-order, pelunasan sisa + ongkir dibayarkan setelah foto hasil jadi.
                        </x-info-banner>
                    @endif

                    @if ($banks !== [])
                        <div class="space-y-2.5">
                            <p class="text-sm font-bold text-ink">Transfer ke Rekening Berikut:</p>
                            <div class="grid gap-3 sm:grid-cols-2">
                                @foreach ($banks as $bank)
                                    <div class="rounded-input border border-line bg-canvas p-4">
                                        <p class="text-xs font-bold uppercase tracking-wider text-burgundy">{{ $bank['bank'] ?? '' }}</p>
                                        <p class="code mt-1 text-base font-bold text-ink">{{ $bank['number'] ?? '' }}</p>
                                        <p class="mt-0.5 text-xs text-muted">a.n. {{ $bank['name'] ?? '' }}</p>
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

                    <div class="flex flex-wrap gap-3 pt-2">
                        @if (Route::has('payment.show'))
                            <x-button :href="route('payment.show', $order->code)" icon="upload">
                                Unggah Bukti Pembayaran
                            </x-button>
                        @endif

                        @if (Route::has('tracking'))
                            <x-button variant="secondary" :href="route('tracking')" icon="receipt_long">
                                Lacak Pesanan
                            </x-button>
                        @endif

                        <x-wa-button :message="'Halo Loopie Carry, saya baru membuat pesanan #' . $order->code . '.'">
                            Konfirmasi via WA
                        </x-wa-button>
                    </div>
                </div>
            @endif

            {{-- Ringkasan Item & Pengiriman --}}
            <div class="card p-6 sm:p-8 space-y-4">
                <h2 class="heading h3">Detail Pesanan</h2>

                <ul class="divide-y divide-line-soft">
                    @foreach ($order->items as $item)
                        <li class="flex items-start justify-between gap-4 py-3 first:pt-0 last:pb-0 text-sm">
                            <div>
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

                <div class="border-t border-line-soft pt-3 space-y-1.5 text-sm">
                    <div class="flex justify-between text-muted">
                        <span>Subtotal produk</span>
                        <span class="font-bold text-ink">{{ rupiah($order->subtotal) }}</span>
                    </div>
                    <div class="flex justify-between text-muted">
                        <span>
                            Ongkir
                            @if ($order->courier)
                                ({{ strtoupper($order->courier) }} {{ $order->courier_service }})
                            @endif
                        </span>
                        <span class="font-bold text-ink">
                            {{ $order->shipping_cost !== null ? rupiah($order->shipping_cost) : 'Dikonfirmasi admin' }}
                        </span>
                    </div>
                    @if ($order->type->usesDownPayment())
                        <div class="flex justify-between text-muted">
                            <span>Sisa pelunasan nanti</span>
                            <span class="font-bold text-ink">
                                {{ $order->shipping_cost !== null ? rupiah($order->remaining_amount) : rupiah($order->remaining_amount).' + ongkir' }}
                            </span>
                        </div>
                    @endif
                </div>

                <div class="border-t border-line-soft pt-3 text-sm text-muted">
                    <p class="font-bold text-ink">Tujuan Pengiriman</p>
                    <p class="mt-0.5">
                        {{ $order->shipping_address['recipient'] ?? $order->guest_name }} · {{ $order->guest_phone }}
                    </p>
                    <p>
                        {{ $order->shipping_address['address'] ?? '' }}
                        @if (! empty($order->shipping_address['destination_label']))
                            , {{ $order->shipping_address['destination_label'] }}
                        @endif
                        @if (! empty($order->shipping_address['postal_code']))
                            {{ $order->shipping_address['postal_code'] }}
                        @endif
                    </p>
                </div>

                <div class="pt-2">
                    <x-button variant="secondary" :href="route('catalog')">Belanja Lagi</x-button>
                </div>
            </div>
        </div>
    </section>
@endsection

