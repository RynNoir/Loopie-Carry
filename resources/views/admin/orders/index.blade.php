<div class="space-y-6">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-end">
        <x-input
            name="search"
            label="Cari pesanan"
            type="search"
            placeholder="Kode (#LC-...), nama pembeli, atau no. HP"
            wire:model.live.debounce.300ms="search"
            class="flex-1"
        />
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:w-[420px]">
            <x-input name="status" label="Status Pesanan" type="select" wire:model.live="status">
                <option value="">Semua status</option>
                @foreach ($statuses as $item)
                    <option value="{{ $item->value }}">{{ $item->label() }}</option>
                @endforeach
            </x-input>
            <x-input name="type" label="Tipe Produk" type="select" wire:model.live="type">
                <option value="">Semua tipe</option>
                @foreach ($types as $item)
                    <option value="{{ $item->value }}">{{ $item->label() }}</option>
                @endforeach
            </x-input>
        </div>
    </div>

    <x-card padding="none" wire:loading.class="opacity-60">
        @if ($orders->isEmpty())
            <x-empty-state :message="$filtered ? 'Tidak ada pesanan yang cocok dengan filter.' : 'Belum ada pesanan masuk.'">
                @if ($filtered)
                    <x-button variant="secondary" wire:click="resetFilters">Hapus Filter</x-button>
                @endif
            </x-empty-state>
        @else
            {{-- Tampilan Mobile (< md) --}}
            <ul class="divide-y divide-line-soft md:hidden">
                @foreach ($orders as $order)
                    @php
                        $firstItem = $order->items->first();
                        $extraItems = max(0, $order->items->count() - 1);
                        $latestPayment = $order->payments->first();
                    @endphp
                    <li wire:key="order-mobile-{{ $order->id }}" class="space-y-3 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ route('admin.orders.show', $order) }}" class="code text-burgundy hover:underline">#{{ $order->code }}</a>
                                <p class="font-bold text-ink">{{ $order->guest_name }}</p>
                                <p class="text-xs text-muted">{{ $order->created_at?->translatedFormat('j M Y, H.i') }} WIB</p>
                            </div>
                            <x-type-label :type="$order->type" />
                        </div>

                        <p class="text-sm text-muted">
                            {{ $firstItem ? $firstItem->product_name : 'Pesanan Custom' }}@if ($firstItem && $firstItem->qty > 1) ({{ $firstItem->qty }}x)@endif
                            @if ($extraItems > 0)
                                + {{ $extraItems }} produk lainnya
                            @endif
                        </p>

                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <x-price :amount="$order->total" />
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($latestPayment)
                                    <x-status-badge :status="$latestPayment->status" />
                                @endif
                                <span class="text-sm font-bold text-ink">{{ $order->status->label() }}</span>
                            </div>
                        </div>

                        <x-button variant="secondary" size="sm" :href="route('admin.orders.show', $order)" class="w-full">
                            Kelola Pesanan
                        </x-button>
                    </li>
                @endforeach
            </ul>

            {{-- Tampilan Desktop (md+) --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full min-w-[820px] text-left text-sm">
                    <thead class="bg-mist text-[13px] font-bold uppercase text-burgundy">
                        <tr>
                            <th scope="col" class="px-6 py-4">Kode</th>
                            <th scope="col" class="px-4 py-4">Pelanggan</th>
                            <th scope="col" class="px-4 py-4">Produk</th>
                            <th scope="col" class="px-4 py-4">Tipe</th>
                            <th scope="col" class="px-4 py-4">Total</th>
                            <th scope="col" class="px-4 py-4">Pembayaran</th>
                            <th scope="col" class="px-4 py-4">Status Pesanan</th>
                            <th scope="col" class="px-6 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-soft">
                        @foreach ($orders as $order)
                            @php
                                $firstItem = $order->items->first();
                                $extraItems = max(0, $order->items->count() - 1);
                                $latestPayment = $order->payments->first();
                            @endphp
                            <tr wire:key="order-row-{{ $order->id }}" class="hover:bg-canvas/50">
                                <td class="whitespace-nowrap px-6 py-4">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="code font-bold text-burgundy hover:underline">#{{ $order->code }}</a>
                                    <span class="block text-xs text-muted">{{ $order->created_at?->translatedFormat('j M Y') }}</span>
                                </td>
                                <td class="px-4 py-4">
                                    <p class="font-bold text-ink">{{ $order->guest_name }}</p>
                                    <p class="text-xs text-muted">{{ $order->guest_phone }}</p>
                                </td>
                                <td class="px-4 py-4 text-ink">
                                    {{ $firstItem ? $firstItem->product_name : 'Pesanan Custom' }}@if ($firstItem && $firstItem->qty > 1) ({{ $firstItem->qty }}x)@endif
                                    @if ($extraItems > 0)
                                        <span class="block text-xs text-muted">+ {{ $extraItems }} produk lainnya</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-4">
                                    <x-type-label :type="$order->type" />
                                </td>
                                <td class="whitespace-nowrap px-4 py-4">
                                    <x-price :amount="$order->total" />
                                </td>
                                <td class="whitespace-nowrap px-4 py-4">
                                    @if ($latestPayment)
                                        <x-status-badge :status="$latestPayment->status" />
                                    @else
                                        <span class="text-xs text-muted">Belum ada</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 font-medium text-ink">
                                    {{ $order->status->label() }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    <x-button variant="secondary" size="sm" :href="route('admin.orders.show', $order)">Detail</x-button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>

    {{ $orders->links('admin.partials.pagination') }}
</div>
