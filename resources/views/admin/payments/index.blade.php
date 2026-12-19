<div class="space-y-6">
    @if ($pendingVerificationCount > 0)
        <x-info-banner icon="schedule">
            Ada {{ $pendingVerificationCount }} bukti transfer menunggu verifikasi admin.
        </x-info-banner>
    @endif

    <div class="flex flex-col gap-4 lg:flex-row lg:items-end">
        <x-input
            name="search"
            label="Cari pembayaran"
            type="search"
            placeholder="Kode pesanan (#LC-...) atau nama pembeli"
            wire:model.live.debounce.300ms="search"
            class="flex-1"
        />
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:w-[420px]">
            <x-input name="status" label="Status Pembayaran" type="select" wire:model.live="status">
                <option value="">Semua status</option>
                @foreach ($statuses as $item)
                    <option value="{{ $item->value }}">{{ $item->label() }}</option>
                @endforeach
            </x-input>
            <x-input name="kind" label="Jenis Tagihan" type="select" wire:model.live="kind">
                <option value="">Semua jenis</option>
                @foreach ($kinds as $item)
                    <option value="{{ $item->value }}">{{ $item->label() }}</option>
                @endforeach
            </x-input>
        </div>
    </div>

    <x-card padding="none" wire:loading.class="opacity-60">
        @if ($payments->isEmpty())
            <x-empty-state :message="$filtered ? 'Tidak ada pembayaran yang cocok dengan filter.' : 'Belum ada data pembayaran.'">
                @if ($filtered)
                    <x-button variant="secondary" wire:click="resetFilters">Hapus Filter</x-button>
                @endif
            </x-empty-state>
        @else
            <ul class="divide-y divide-line-soft">
                @foreach ($payments as $payment)
                    @php
                        $canVerify = in_array($payment->status, [\App\Enums\PaymentStatus::Pending, \App\Enums\PaymentStatus::MenungguVerifikasi], true);
                    @endphp
                    <li wire:key="admin-payment-{{ $payment->id }}" class="space-y-4 p-4 lg:p-6">
                        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                            <div class="flex min-w-0 items-start gap-4">
                                @if ($payment->proof_path)
                                    <button
                                        type="button"
                                        wire:click="togglePreview({{ $payment->id }})"
                                        class="shrink-0 overflow-hidden rounded-input border border-line bg-canvas transition hover:border-burgundy"
                                        aria-label="Lihat bukti transfer #{{ $payment->order->code }}"
                                    >
                                        <img
                                            src="{{ route('admin.payments.proof', $payment) }}"
                                            alt="Bukti transfer #{{ $payment->order->code }}"
                                            width="64"
                                            height="64"
                                            class="size-16 object-cover"
                                        >
                                    </button>
                                @else
                                    <span class="flex size-16 shrink-0 items-center justify-center rounded-input border border-line bg-canvas text-muted">
                                        <x-icon name="payments" :size="24" />
                                    </span>
                                @endif

                                <div class="min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('admin.orders.show', $payment->order) }}" class="code font-bold text-burgundy hover:underline">
                                            #{{ $payment->order->code }}
                                        </a>
                                        <x-badge :color="$payment->kind->color()">{{ $payment->kind->label() }}</x-badge>
                                        <x-status-badge :status="$payment->status" />
                                    </div>
                                    <p class="font-bold text-ink">{{ $payment->order->guest_name }}</p>
                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted">
                                        <span>Nominal: <strong class="text-burgundy">{{ rupiah($payment->amount) }}</strong></span>
                                        <span>Status pesanan: {{ $payment->order->status->label() }}</span>
                                        @if ($payment->paid_at)
                                            <span>Dibayar {{ $payment->paid_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') }} WIB</span>
                                        @elseif ($payment->expires_at)
                                            <span>Batas {{ $payment->expires_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') }} WIB</span>
                                        @endif
                                    </div>
                                    @if ($payment->reject_reason)
                                        <p class="text-xs text-danger-fg">Alasan penolakan: {{ $payment->reject_reason }}</p>
                                    @endif
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                @if ($payment->proof_path)
                                    <x-button variant="soft" size="sm" wire:click="togglePreview({{ $payment->id }})">
                                        {{ $previewPaymentId === $payment->id ? 'Tutup Bukti' : 'Lihat Bukti' }}
                                    </x-button>
                                @endif

                                @if ($canVerify)
                                    <x-button
                                        size="sm"
                                        icon="check_circle"
                                        wire:click="approve({{ $payment->id }})"
                                        wire:confirm="Terima pembayaran {{ $payment->kind->label() }} sebesar {{ rupiah($payment->amount) }} untuk #{{ $payment->order->code }}?"
                                    >
                                        Terima
                                    </x-button>
                                    <x-button variant="danger" size="sm" icon="cancel" wire:click="openRejectForm({{ $payment->id }})">
                                        Tolak
                                    </x-button>
                                @endif

                                <x-button variant="secondary" size="sm" :href="route('admin.orders.show', $payment->order)">Detail</x-button>
                            </div>
                        </div>

                        @if ($previewPaymentId === $payment->id && $payment->proof_path)
                            <div class="rounded-input border border-line bg-canvas p-4">
                                <img
                                    src="{{ route('admin.payments.proof', $payment) }}"
                                    alt="Bukti transfer lengkap #{{ $payment->order->code }}"
                                    class="mx-auto max-h-96 w-auto rounded-input bg-white object-contain"
                                >
                            </div>
                        @endif

                        @if ($rejectingPaymentId === $payment->id)
                            <form wire:submit="submitReject" class="space-y-3 rounded-input border border-danger-fg/30 bg-danger-bg/30 p-4">
                                <x-input
                                    name="rejectReason"
                                    label="Alasan Penolakan Bukti (#{{ $payment->order->code }})"
                                    placeholder="Mis. nominal transfer kurang atau foto bukti buram"
                                    wire:model="rejectReason"
                                    class="[&_.input]:bg-white"
                                />
                                <div class="flex flex-wrap justify-end gap-2">
                                    <x-button variant="secondary" size="sm" wire:click="closeRejectForm">Batal</x-button>
                                    <x-button type="submit" variant="danger" size="sm" wire:loading.attr="disabled">Konfirmasi Tolak</x-button>
                                </div>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>

    {{ $payments->links('admin.partials.pagination') }}
</div>
