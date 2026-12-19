<div class="space-y-6">
    @if ($lastOrder && $waUpdateUrl)
        <div class="info-banner flex-wrap justify-between">
            <div class="flex items-center gap-3">
                <x-icon name="check_circle" class="shrink-0 text-ready-fg" />
                <span>Status pesanan <span class="code">#{{ $lastOrder->code }}</span> diperbarui menjadi <strong>{{ $lastOrder->status->label() }}</strong>.</span>
            </div>
            <x-button size="sm" variant="primary" :href="$waUpdateUrl" target="_blank" rel="noopener">
                Kirim Update via WA
            </x-button>
        </div>
    @endif

    <div class="flex flex-col gap-4 sm:flex-row sm:items-end">
        <x-input
            name="search"
            label="Cari pengiriman"
            type="search"
            placeholder="Kode (#LC-...), nama pembeli, atau no. resi"
            wire:model.live.debounce.300ms="search"
            class="flex-1"
        />
        <x-input name="stage" label="Tahap Pengiriman" type="select" wire:model.live="stage" class="sm:w-64">
            <option value="">Semua (Lunas – Selesai)</option>
            <option value="lunas">Perlu Dikemas (Lunas)</option>
            <option value="dikemas">Siap Input Resi (Dikemas)</option>
            <option value="dikirim">Sedang Dikirim</option>
            <option value="selesai">Selesai</option>
        </x-input>
    </div>

    <x-card padding="none" wire:loading.class="opacity-60">
        @if ($orders->isEmpty())
            <x-empty-state :message="$filtered ? 'Tidak ada pengiriman yang cocok.' : 'Belum ada pesanan yang siap dikemas atau dikirim.'">
                @if ($filtered)
                    <x-button variant="secondary" wire:click="resetFilters">Hapus Filter</x-button>
                @endif
            </x-empty-state>
        @else
            <ul class="divide-y divide-line-soft">
                @foreach ($orders as $order)
                    @php
                        $address = $order->shipping_address ?? [];
                        $destLabel = $address['destination_label'] ?? ($address['address'] ?? 'Alamat belum tersedia');
                    @endphp
                    <li wire:key="shipment-{{ $order->id }}" class="space-y-4 p-4 lg:p-6">
                        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="code font-bold text-burgundy hover:underline">#{{ $order->code }}</a>
                                    <x-type-label :type="$order->type" />
                                    <x-status-badge :status="$order->status" />
                                </div>
                                <p class="font-bold text-ink">{{ $order->guest_name }} · {{ $order->guest_phone }}</p>
                                <p class="text-sm text-muted">
                                    Tujuan: {{ $destLabel }}
                                    @if ($order->courier)
                                        · Kurir: <strong class="uppercase text-ink">{{ $order->courier }} {{ $order->courier_service }}</strong>
                                    @endif
                                    @if ($order->tracking_number)
                                        · Resi: <span class="code text-burgundy">{{ $order->tracking_number }}</span>
                                    @endif
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                @if ($order->status === \App\Enums\OrderStatus::Lunas)
                                    <x-button size="sm" icon="package_2" wire:click="markPacked({{ $order->id }})">Tandai Dikemas</x-button>
                                @elseif ($order->status === \App\Enums\OrderStatus::Dikemas)
                                    <x-button size="sm" icon="local_shipping" wire:click="openShipForm({{ $order->id }})">Input Resi &amp; Kirim</x-button>
                                @elseif ($order->status === \App\Enums\OrderStatus::Dikirim)
                                    <x-button size="sm" icon="check_circle" wire:click="markCompleted({{ $order->id }})" wire:confirm="Tandai pesanan #{{ $order->code }} sudah diterima & selesai?">Selesai</x-button>
                                @endif

                                <x-button variant="secondary" size="sm" :href="route('admin.orders.show', $order)">Detail</x-button>
                            </div>
                        </div>

                        @if ($shippingOrderId === $order->id)
                            <form wire:submit="submitShipment" class="space-y-4 rounded-input border border-line bg-canvas p-4">
                                <h3 class="text-sm font-bold text-burgundy">Input Kurir &amp; Nomor Resi (#{{ $order->code }})</h3>
                                <div class="grid gap-3 sm:grid-cols-3">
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
                                        placeholder="Masukkan nomor resi"
                                        wire:model="tracking_number"
                                        class="[&_.input]:bg-white"
                                    />
                                </div>
                                <div class="flex flex-wrap justify-end gap-2">
                                    <x-button variant="secondary" size="sm" wire:click="closeShipForm">Batal</x-button>
                                    <x-button type="submit" size="sm" wire:loading.attr="disabled">Simpan &amp; Tandai Dikirim</x-button>
                                </div>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>

    {{ $orders->links('admin.partials.pagination') }}
</div>
