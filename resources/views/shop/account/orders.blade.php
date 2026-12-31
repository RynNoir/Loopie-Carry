<section class="bg-canvas py-6 sm:py-10 lg:py-12">
    <div class="container-page max-w-4xl space-y-6">
        @include('shop.account.partials.nav')

        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <h2 class="heading h2">Pesanan Saya</h2>

            <div class="sm:w-64">
                <x-input name="status" label="Filter Status" type="select" wire:model.live="status">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $item)
                        <option value="{{ $item->value }}">{{ $item->label() }}</option>
                    @endforeach
                </x-input>
            </div>
        </div>

        @if ($orders->isEmpty())
            <div class="card p-6">
                <x-empty-state :message="$status !== '' ? 'Tidak ada pesanan dengan status tersebut.' : 'Kamu belum memiliki pesanan.'">
                    @if ($status !== '')
                        <x-button variant="secondary" wire:click="resetFilter">Tampilkan Semua</x-button>
                    @else
                        <x-button :href="route('catalog')">Lihat Katalog</x-button>
                    @endif
                </x-empty-state>
            </div>
        @else
            <div class="space-y-4">
                @foreach ($orders as $order)
                    @php
                        $firstItem = $order->items->first();
                        $extraCount = max(0, $order->items->count() - 1);
                    @endphp
                    <div wire:key="my-order-{{ $order->id }}" class="card p-5 space-y-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('account.orders.show', $order->code) }}" class="code font-bold text-burgundy hover:underline">
                                        #{{ $order->code }}
                                    </a>
                                    <x-type-label :type="$order->type" />
                                </div>
                                <p class="mt-1 text-xs text-muted">
                                    {{ $order->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') }} WIB
                                </p>
                            </div>
                            <x-status-badge :status="$order->status" />
                        </div>

                        @if ($firstItem)
                            <p class="text-sm text-ink">
                                <span class="font-bold">{{ $firstItem->product_name }}</span> × {{ $firstItem->qty }}
                                @if ($extraCount > 0)
                                    <span class="text-muted">+ {{ $extraCount }} produk lainnya</span>
                                @endif
                            </p>
                        @endif

                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line-soft pt-3">
                            <div>
                                <p class="text-xs text-muted">
                                    {{ $order->type->usesDownPayment() ? 'Total pesanan' : 'Total bayar' }}
                                </p>
                                <p class="font-bold text-burgundy">
                                    {{ $order->shipping_cost !== null ? rupiah($order->total) : rupiah($order->subtotal).' + ongkir' }}
                                </p>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                @if ($order->can_pay_now && Route::has('payment.show'))
                                    <x-button size="sm" :href="route('payment.show', $order->code)" icon="upload">
                                        {{ $order->pay_button_label }}
                                    </x-button>
                                @endif

                                <x-button variant="secondary" size="sm" :href="route('account.orders.show', $order->code)">
                                    Detail & Timeline
                                </x-button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($orders->hasPages())
                <div class="pt-2">
                    {{ $orders->links('shop.partials.pagination') }}
                </div>
            @endif
        @endif
    </div>
</section>
