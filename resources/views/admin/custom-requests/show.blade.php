<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('admin.custom-requests.index') }}" class="btn btn-soft btn-sm">
                <x-icon name="arrow_back" :size="18" />
                Kembali
            </a>
            <span class="code text-base font-bold text-burgundy">#REQ-{{ $customReq->id }}</span>
            <x-status-badge :status="$customReq->status" />
        </div>

        @if ($buyerWaUrl)
            <x-button variant="secondary" size="sm" :href="$buyerWaUrl" target="_blank" rel="noopener">
                {{ $customReq->status === \App\Enums\CustomRequestStatus::PenawaranDikirim ? 'Kirim Penawaran via WA' : 'Hubungi Pembeli via WA' }}
            </x-button>
        @endif
    </div>

    <div class="grid gap-6 lg:grid-cols-12 lg:items-start">
        {{-- Kolom Kiri: Detail Permintaan & Foto Referensi --}}
        <div class="space-y-6 lg:col-span-7">
            <x-card class="space-y-4">
                <h2 class="heading h3">Detail Permintaan Pembeli</h2>

                <div class="grid gap-4 rounded-input border border-line bg-canvas p-4 text-sm sm:grid-cols-2">
                    <div>
                        <p class="text-xs font-bold uppercase text-muted">Nama Pemesan</p>
                        <p class="mt-0.5 font-bold text-ink">{{ $customReq->guest_name }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-bold uppercase text-muted">Nomor WhatsApp</p>
                        <p class="mt-0.5 font-bold text-ink">{{ $customReq->phone }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-bold uppercase text-muted">Kategori</p>
                        <p class="mt-0.5 font-bold text-ink">{{ $customReq->category?->name ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-bold uppercase text-muted">Tanggal Dibutuhkan</p>
                        <p class="mt-0.5 font-bold text-ink">{{ $customReq->needed_by?->translatedFormat('d M Y') ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-bold uppercase text-muted">Warna</p>
                        <p class="mt-0.5 font-bold text-ink">{{ $customReq->colors ?: '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-bold uppercase text-muted">Ukuran</p>
                        <p class="mt-0.5 font-bold text-ink">{{ $customReq->size_note ?: '-' }}</p>
                    </div>
                </div>

                <div>
                    <p class="text-xs font-bold uppercase text-muted">Deskripsi Keinginan</p>
                    <p class="mt-1 whitespace-pre-line text-sm text-ink">{{ $customReq->description }}</p>
                </div>

                @if ($customReq->images->isNotEmpty())
                    <div>
                        <p class="text-xs font-bold uppercase text-muted">Gambar Referensi ({{ $customReq->images->count() }})</p>
                        <div class="mt-2 flex flex-wrap gap-3">
                            @foreach ($customReq->images as $index => $image)
                                <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->path) }}" target="_blank" rel="noopener"
                                    class="size-28 overflow-hidden rounded-input border border-line bg-mist">
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->path) }}"
                                        alt="Referensi {{ $index + 1 }}" class="h-full w-full object-cover">
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </x-card>

            @if ($customReq->order)
                <x-card class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase text-muted">Pesanan Terhubung</p>
                        <p class="mt-0.5 font-bold text-ink">
                            <span class="code text-burgundy">#{{ $customReq->order->code }}</span>
                            · {{ $customReq->order->status->label() }}
                        </p>
                    </div>
                    <x-button variant="secondary" size="sm" :href="route('admin.orders.show', $customReq->order)">
                        Buka Pesanan
                    </x-button>
                </x-card>
            @endif
        </div>

        {{-- Kolom Kanan: Aksi Admin & Penawaran --}}
        <div class="space-y-6 lg:col-span-5">
            @if ($customReq->status === \App\Enums\CustomRequestStatus::Diajukan)
                <x-card class="space-y-3">
                    <h2 class="heading h3">Tinjau Request</h2>
                    <p class="text-sm text-muted">Tandai request sedang ditinjau sambil menyiapkan estimasi harga dan berat.</p>
                    <x-button variant="soft" wire:click="markInReview" class="w-full">
                        Tandai Sedang Ditinjau
                    </x-button>
                </x-card>
            @endif

            @if ($canOffer)
                <x-card>
                    <form wire:submit="sendOffer" class="space-y-4">
                        <h2 class="heading h3">Kirim Penawaran Harga</h2>

                        <x-input name="offeredPrice" label="Harga Penawaran (Rp)" type="number" inputmode="numeric"
                            wire:model="offeredPrice" placeholder="Contoh: 180000" required />

                        <x-input name="offeredWeightGram" label="Estimasi Berat (gram)" type="number" inputmode="numeric"
                            wire:model="offeredWeightGram" placeholder="Contoh: 450"
                            hint="Dipakai untuk menghitung ongkir saat pembeli menyetujui." required />

                        <x-input name="adminNote" label="Catatan untuk Pembeli (Opsional)" type="textarea"
                            wire:model="adminNote" placeholder="Contoh: Estimasi pengerjaan 10 hari, termasuk furing katun." />

                        <x-button type="submit" wire:loading.attr="disabled" class="w-full">
                            Kirim Penawaran
                        </x-button>
                    </form>
                </x-card>

                <x-card>
                    <form wire:submit="reject" class="space-y-4">
                        <h2 class="heading h3">Tolak Request</h2>

                        <x-input name="rejectReason" label="Alasan Penolakan" type="textarea"
                            wire:model="rejectReason" placeholder="Contoh: Jadwal produksi bulan ini sudah penuh." required />

                        <x-button type="submit" variant="danger" wire:loading.attr="disabled" class="w-full">
                            Tolak Request
                        </x-button>
                    </form>
                </x-card>
            @elseif ($customReq->offered_price)
                <x-card class="space-y-4">
                    <h2 class="heading h3">Penawaran Terkirim</h2>

                    <div class="space-y-2 rounded-input border border-line bg-canvas p-4 text-sm">
                        <div class="flex justify-between">
                            <span class="text-muted">Harga penawaran</span>
                            <span class="font-bold text-burgundy">{{ rupiah($customReq->offered_price) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted">DP ({{ $dpPercent }}%)</span>
                            <span class="font-bold text-ink">{{ rupiah($dpAmount) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted">Estimasi berat</span>
                            <span class="font-bold text-ink">{{ $customReq->offered_weight_gram }} gram</span>
                        </div>
                        @if ($customReq->admin_note)
                            <div class="border-t border-line-soft pt-2 text-muted">
                                <strong class="text-ink">Catatan:</strong> {{ $customReq->admin_note }}
                            </div>
                        @endif
                    </div>

                    <div class="space-y-2">
                        <p class="text-xs font-bold uppercase text-muted">Link Penawaran Pembeli (Signed URL)</p>
                        <input type="text" readonly value="{{ $offerUrl }}" class="input h-11 text-xs"
                            onclick="this.select()">
                    </div>

                    @if ($canCancel)
                        <x-button variant="soft" wire:click="cancel" wire:confirm="Batalkan request custom #REQ-{{ $customReq->id }}?" class="w-full">
                            Batalkan Request
                        </x-button>
                    @endif
                </x-card>
            @elseif ($customReq->admin_note)
                <x-card class="space-y-2">
                    <h2 class="heading h3">Catatan Admin</h2>
                    <p class="text-sm text-muted">{{ $customReq->admin_note }}</p>
                </x-card>
            @endif
        </div>
    </div>
</div>
