@php
    $items = $summary['items'];
    $readyItems = $summary['ready_items'];
    $preorderItems = $summary['preorder_items'];
    $isMixed = $summary['is_mixed'];
    $hasPreorder = $summary['has_preorder'];
    $dpPercent = $summary['dp_percent'];
@endphp

<section @class(['bg-canvas py-6 sm:py-10 lg:py-12', 'pb-28 lg:pb-12' => $summary['total_qty'] > 0 && ! $isMixed])>
    <div class="container-page">
        <div class="mb-6 hidden items-baseline justify-between gap-4 lg:flex">
            <h1 class="heading h1">
                Keranjang Belanja
                @if ($summary['total_qty'] > 0)
                    <span class="font-sans text-xl font-bold text-muted">({{ $summary['total_qty'] }})</span>
                @endif
            </h1>

            <a href="{{ menu_url('catalog') }}" class="link text-sm">Lanjut Belanja</a>
        </div>

        @if ($items->isEmpty())
            <div class="card p-6 sm:p-10">
                <h1 class="sr-only">Keranjang Belanja</h1>
                <x-empty-state message="Keranjangmu masih kosong.">
                    <x-button :href="menu_url('catalog')">Lihat Katalog</x-button>
                </x-empty-state>
            </div>
        @else
            <div class="space-y-4">
                @if ($hasPreorder)
                    <x-info-banner>
                        Item pre-order dibayar DP {{ $dpPercent }}% dulu.
                    </x-info-banner>
                @endif

                @if ($isMixed)
                    <div role="alert" class="flex items-start gap-3 rounded-input border border-danger-fg/30 bg-danger-bg/50 px-5 py-4 text-sm font-bold text-danger-fg">
                        <x-icon name="warning" :size="20" class="mt-0.5 shrink-0" />
                        <p>
                            Produk Ready Stock dan Pre-order tidak bisa digabung dalam satu checkout karena alur pembayarannya berbeda.
                            Pilih salah satu grup di bawah dengan tombol <strong>Checkout yang ini dulu</strong>.
                        </p>
                    </div>
                @endif
            </div>

            @if ($isMixed)
                <div class="mt-6 grid gap-8 lg:grid-cols-2 lg:items-start">
                    {{-- Grup Ready Stock --}}
                    <div class="space-y-4">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="heading h3">Ready Stock ({{ $readyItems->sum('qty') }})</h2>
                            <x-badge color="ready">Bayar Lunas</x-badge>
                        </div>

                        <div class="space-y-3">
                            @foreach ($readyItems as $item)
                                @include('shop.partials.cart-item-card', ['item' => $item])
                            @endforeach
                        </div>

                        <div class="card p-5 space-y-4">
                            <div class="flex items-center justify-between text-sm text-muted">
                                <span>Subtotal ({{ $readyItems->sum('qty') }} barang)</span>
                                <span class="font-bold text-ink">{{ rupiah($summary['ready_subtotal']) }}</span>
                            </div>
                            <div class="flex items-center justify-between text-sm text-muted">
                                <span>Ongkir</span>
                                <span>Dihitung saat checkout</span>
                            </div>
                            <x-button wire:click="checkout('ready')" wire:loading.attr="disabled" class="w-full">
                                Checkout yang ini dulu
                            </x-button>
                        </div>
                    </div>

                    {{-- Grup Pre-order --}}
                    <div class="space-y-4">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="heading h3">Pre-order ({{ $preorderItems->sum('qty') }})</h2>
                            <x-badge color="preorder">DP {{ $dpPercent }}%</x-badge>
                        </div>

                        <div class="space-y-3">
                            @foreach ($preorderItems as $item)
                                @include('shop.partials.cart-item-card', ['item' => $item])
                            @endforeach
                        </div>

                        <div class="card p-5 space-y-4">
                            <div class="flex items-center justify-between text-sm text-muted">
                                <span>Subtotal ({{ $preorderItems->sum('qty') }} barang)</span>
                                <span class="font-bold text-ink">{{ rupiah($summary['preorder_subtotal']) }}</span>
                            </div>
                            <div class="flex items-center justify-between text-sm text-muted">
                                <span>Ongkir</span>
                                <span>Dihitung saat checkout</span>
                            </div>
                            <div class="rounded-input bg-burgundy p-4 text-white">
                                <div class="flex items-baseline justify-between gap-3">
                                    <span class="text-sm font-bold">Bayar sekarang (DP {{ $dpPercent }}%)</span>
                                    <span class="font-display text-xl font-bold">{{ rupiah($summary['dp_amount']) }}</span>
                                </div>
                                <div class="mt-1 flex items-baseline justify-between gap-3 text-xs text-mist">
                                    <span>Sisa pelunasan (+ ongkir nanti)</span>
                                    <span class="font-bold">{{ rupiah($summary['remaining_product_amount']) }}</span>
                                </div>
                            </div>
                            <x-button wire:click="checkout('preorder')" wire:loading.attr="disabled" class="w-full">
                                Checkout yang ini dulu
                            </x-button>
                        </div>
                    </div>
                </div>
            @else
                <div class="mt-6 grid gap-8 lg:grid-cols-12 lg:items-start">
                    {{-- Daftar Item --}}
                    <div class="space-y-4 lg:col-span-7 xl:col-span-8">
                        @foreach ($items as $item)
                            @include('shop.partials.cart-item-card', ['item' => $item])
                        @endforeach
                    </div>

                    {{-- Ringkasan Pesanan (Desktop Sticky) --}}
                    <aside class="lg:sticky lg:top-24 lg:col-span-5 xl:col-span-4">
                        <div class="card p-6 space-y-4">
                            <h2 class="heading h3">Ringkasan Pesanan</h2>

                            <div class="space-y-2.5 text-sm">
                                <div class="flex items-center justify-between gap-3 text-muted">
                                    <span>Subtotal ({{ $summary['total_qty'] }} barang)</span>
                                    <span class="font-bold text-ink">{{ rupiah($summary['subtotal']) }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-3 text-muted">
                                    <span>Ongkir</span>
                                    <span>Dihitung saat checkout</span>
                                </div>
                            </div>

                            <div class="border-t border-line pt-3 flex items-baseline justify-between gap-3">
                                <span class="font-bold text-ink">Total sementara</span>
                                <x-price :amount="$summary['subtotal']" large />
                            </div>

                            @if ($hasPreorder)
                                <div class="rounded-input bg-burgundy p-4 text-white">
                                    <div class="flex items-baseline justify-between gap-3">
                                        <span class="text-sm font-bold">Bayar sekarang (DP {{ $dpPercent }}%)</span>
                                        <span class="font-display text-2xl font-bold">{{ rupiah($summary['dp_amount']) }}</span>
                                    </div>
                                    <div class="mt-1 flex items-baseline justify-between gap-3 text-xs text-mist">
                                        <span>Pelunasan nanti (+ ongkir)</span>
                                        <span class="font-bold">{{ rupiah($summary['remaining_product_amount']) }}</span>
                                    </div>
                                </div>
                            @endif

                            <x-button wire:click="checkout(null)" wire:loading.attr="disabled" class="hidden w-full lg:inline-flex">
                                <span wire:loading.remove wire:target="checkout">Checkout</span>
                                <span wire:loading wire:target="checkout">Memproses…</span>
                            </x-button>
                        </div>
                    </aside>
                </div>

                {{-- Sticky Bar Checkout Mobile (menggantikan bottom nav) --}}
                <div class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-white px-4 py-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] lg:hidden">
                    <div class="mx-auto flex max-w-lg items-center justify-between gap-4">
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-muted">
                                {{ $hasPreorder ? "Bayar sekarang (DP {$dpPercent}%)" : 'Subtotal sementara' }}
                            </p>
                            <p class="font-display text-xl font-bold text-burgundy">
                                {{ rupiah($hasPreorder ? $summary['dp_amount'] : $summary['subtotal']) }}
                            </p>
                        </div>

                        <x-button wire:click="checkout(null)" wire:loading.attr="disabled" class="shrink-0 px-7">
                            <span wire:loading.remove wire:target="checkout">Checkout</span>
                            <span wire:loading wire:target="checkout">Memproses…</span>
                        </x-button>
                    </div>
                </div>
            @endif
        @endif
    </div>
</section>
