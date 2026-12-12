<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-lg font-bold text-burgundy">Halo, Kak {{ auth()->user()->name }} 👋</p>
            <p class="text-sm text-muted">Panel Admin · Ringkasan pesanan dan operasional toko Loopie Carry.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <x-button variant="secondary" size="sm" icon="settings" :href="route('admin.settings.index')">Pengaturan Toko</x-button>
        </div>
    </div>

    {{-- 4 Kartu Statistik Utama --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4 lg:gap-6">
        <x-card class="flex flex-col justify-between gap-3">
            <span class="text-[13px] font-bold text-ink">Pesanan Bulan Ini</span>
            <p class="font-display text-[40px] font-bold leading-none text-burgundy">{{ $monthlyOrdersCount }}</p>
            <p class="text-[13px] font-bold text-muted">{{ now()->translatedFormat('F Y') }}</p>
        </x-card>

        <x-card class="flex flex-col justify-between gap-3">
            <span class="text-[13px] font-bold text-ink">Pendapatan Bulan Ini</span>
            <p class="font-display text-[40px] font-bold leading-none text-burgundy" title="{{ rupiah($monthlyRevenue) }}">
                {{ $monthlyRevenueCompact }}
            </p>
            <p class="text-[13px] font-bold text-muted">Total {{ rupiah($monthlyRevenue) }}</p>
        </x-card>

        <x-card class="flex flex-col justify-between gap-3">
            <span class="text-[13px] font-bold text-ink">Menunggu DP</span>
            <p class="font-display text-[40px] font-bold leading-none text-burgundy">{{ $waitingDpCount }}</p>
            <p class="text-[13px] font-bold text-muted">
                @if ($waitingFullReadyCount > 0)
                    + {{ $waitingFullReadyCount }} ready menunggu bayar
                @else
                    Pre-order &amp; custom belum DP
                @endif
            </p>
        </x-card>

        <x-card class="flex flex-col justify-between gap-3">
            <span class="text-[13px] font-bold text-ink">Sedang Diproduksi</span>
            <p class="font-display text-[40px] font-bold leading-none text-burgundy">{{ $inProductionCount }}</p>
            <p class="text-[13px] font-bold text-muted">Pre-order &amp; Custom</p>
        </x-card>
    </div>

    {{-- Kuota Pre-order Minggu Ini & Badge Request Custom Baru --}}
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2 lg:gap-6">
        <x-card class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="heading h3">Kuota Pre-order Minggu Ini: {{ $weeklyPreorderUsed }}/{{ $weeklyQuotaLimit }}</h2>
                @if ($quotaRemaining === 0)
                    <x-badge color="danger" icon="warning">Kuota Penuh</x-badge>
                @else
                    <x-badge color="preorder">Tersisa {{ $quotaRemaining }} slot</x-badge>
                @endif
            </div>
            <p class="text-sm text-muted">
                @if ($quotaRemaining === 0)
                    Kuota minggu ini sudah penuh. Checkout pre-order baru akan ditolak sampai minggu depan atau kuota ditambah di Pengaturan.
                @else
                    Tersisa {{ $quotaRemaining }} slot produksi sebelum kuota pre-order minggu ini ditutup.
                @endif
            </p>
            <div class="h-3 w-full overflow-hidden rounded-full bg-line-soft" role="progressbar" aria-valuenow="{{ $weeklyPreorderUsed }}" aria-valuemin="0" aria-valuemax="{{ $weeklyQuotaLimit }}" aria-label="Kuota pre-order minggu ini">
                <div class="h-full rounded-full bg-burgundy transition-all" style="width: {{ $quotaPercentage }}%"></div>
            </div>
        </x-card>

        <x-card class="flex flex-col justify-between gap-4 bg-mist/60">
            <div class="flex items-start justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <x-icon name="loopie:pesan-custom" :size="20" class="text-burgundy" />
                        <h2 class="heading h3">Request Custom Baru</h2>
                    </div>
                    <p class="text-sm text-muted">
                        @if ($newCustomRequestsCount > 0)
                            Ada {{ $newCustomRequestsCount }} permintaan custom baru menunggu tinjauan dan penawaran harga.
                        @else
                            Belum ada permintaan custom baru yang menunggu tinjauan.
                        @endif
                        @if ($reviewingCustomRequestsCount > 0)
                            ({{ $reviewingCustomRequestsCount }} sedang ditinjau.)
                        @endif
                    </p>
                </div>
                <span class="badge bg-mist px-3 py-1.5 text-sm font-bold text-burgundy" aria-label="{{ $newCustomRequestsCount }} request custom baru">
                    {{ $newCustomRequestsCount }} Baru
                </span>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4">
                <span class="text-xs font-bold text-muted">Batas kirim penawaran: maks. 1×24 jam</span>
                @if (Route::has('admin.custom-requests.index'))
                    <x-button size="sm" :href="route('admin.custom-requests.index')">Lihat Request Custom</x-button>
                @endif
            </div>
        </x-card>
    </div>

    {{-- Tabel Pesanan Terbaru --}}
    <x-card padding="none">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line-soft px-5 py-4 lg:px-6">
            <h2 class="heading h3">Pesanan Terbaru</h2>
            @if (Route::has('admin.orders.index'))
                <a href="{{ route('admin.orders.index') }}" class="link text-sm">Lihat Semua Pesanan</a>
            @endif
        </div>

        @if ($recentOrders->isEmpty())
            <x-empty-state message="Belum ada pesanan masuk." />
        @else
            {{-- Tampilan Mobile (< md) --}}
            <ul class="divide-y divide-line-soft md:hidden">
                @foreach ($recentOrders as $order)
                    @php
                        $firstItem = $order->items->first();
                        $extraItems = max(0, $order->items->count() - 1);
                        $latestPayment = $order->payments->first();
                    @endphp
                    <li class="space-y-3 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="code text-burgundy">#{{ $order->code }}</p>
                                <p class="font-bold text-ink">{{ $order->guest_name }}</p>
                            </div>
                            <x-type-label :type="$order->type" />
                        </div>
                        <p class="text-sm text-muted">
                            {{ $firstItem ? $firstItem->product_name : 'Pesanan Custom' }}
                            @if ($firstItem && $firstItem->qty > 1)
                                ({{ $firstItem->qty }}x)
                            @endif
                            @if ($extraItems > 0)
                                + {{ $extraItems }} produk lainnya
                            @endif
                        </p>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <x-price :amount="$order->total" />
                            <div class="flex items-center gap-2">
                                @if ($latestPayment)
                                    <x-status-badge :status="$latestPayment->status" />
                                @endif
                                <span class="text-sm font-medium text-ink">{{ $order->status->label() }}</span>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>

            {{-- Tampilan Desktop (md+) --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full min-w-[720px] text-left text-sm">
                    <thead class="bg-mist text-[13px] font-bold uppercase text-burgundy">
                        <tr>
                            <th scope="col" class="px-6 py-4">Kode</th>
                            <th scope="col" class="px-4 py-4">Pelanggan</th>
                            <th scope="col" class="px-4 py-4">Produk</th>
                            <th scope="col" class="px-4 py-4">Tipe</th>
                            <th scope="col" class="px-4 py-4">Total</th>
                            <th scope="col" class="px-4 py-4">Status Pembayaran</th>
                            <th scope="col" class="px-6 py-4">Status Pesanan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-soft">
                        @foreach ($recentOrders as $order)
                            @php
                                $firstItem = $order->items->first();
                                $extraItems = max(0, $order->items->count() - 1);
                                $latestPayment = $order->payments->first();
                            @endphp
                            <tr class="hover:bg-canvas/50">
                                <td class="whitespace-nowrap px-6 py-4">
                                    <span class="code text-burgundy">#{{ $order->code }}</span>
                                </td>
                                <td class="px-4 py-4 font-medium text-ink">{{ $order->guest_name }}</td>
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
                                <td class="whitespace-nowrap px-6 py-4 font-medium text-ink">
                                    {{ $order->status->label() }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>
</div>
