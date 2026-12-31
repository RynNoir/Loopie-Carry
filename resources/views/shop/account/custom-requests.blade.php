<section class="bg-canvas py-6 sm:py-10 lg:py-12">
    <div class="container-page max-w-4xl space-y-6">
        @include('shop.account.partials.nav')

        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="heading h2">Request Custom Saya</h2>
            <x-button size="sm" icon="add" :href="route('custom')">Ajukan Custom Baru</x-button>
        </div>

        @if ($requests->isEmpty())
            <div class="card p-6">
                <x-empty-state message="Kamu belum pernah mengajukan pesanan custom.">
                    <x-button :href="route('custom')">Ajukan Pesanan Custom</x-button>
                </x-empty-state>
            </div>
        @else
            <div class="space-y-4">
                @foreach ($requests as $req)
                    <div wire:key="account-custom-{{ $req->id }}" class="card p-5 sm:p-6 space-y-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <span class="code text-muted">#REQ-{{ $req->id }} · {{ $req->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y') }}</span>
                                <h3 class="mt-0.5 text-base font-bold text-ink sm:text-lg">
                                    {{ $req->category?->name ?? 'Custom' }} — {{ \Illuminate\Support\Str::limit($req->description, 70) }}
                                </h3>
                            </div>
                            <x-status-badge :status="$req->status" />
                        </div>

                        @include('shop.partials.custom-progress', ['customReq' => $req])

                        @if ($req->offered_price)
                            <div class="flex flex-wrap items-baseline justify-between gap-3 rounded-input border border-line bg-canvas px-4 py-3">
                                <div>
                                    <span class="text-sm text-muted">Penawaran Harga</span>
                                    @if ($req->dp_amount)
                                        <p class="text-xs font-bold text-burgundy">DP ({{ $dpPercent }}%): {{ rupiah($req->dp_amount) }}</p>
                                    @endif
                                </div>
                                <x-price :amount="$req->offered_price" large />
                            </div>
                        @endif

                        <div class="flex flex-wrap gap-3">
                            <x-wa-button :message="'Halo Loopie Carry, saya mau tanya request custom #REQ-' . $req->id . '.'">
                                Tanya Admin
                            </x-wa-button>

                            @if ($req->status === \App\Enums\CustomRequestStatus::PenawaranDikirim)
                                <x-button :href="$req->offer_url">Setujui & Bayar DP</x-button>
                            @elseif ($req->order)
                                <x-button variant="secondary" :href="route('account.orders.show', $req->order->code)">
                                    Lihat Pesanan #{{ $req->order->code }}
                                </x-button>
                            @else
                                <x-button variant="soft" :href="$req->offer_url">Lihat Detail</x-button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($requests->hasPages())
                <div class="pt-2">
                    {{ $requests->links('shop.partials.pagination') }}
                </div>
            @endif
        @endif
    </div>
</section>
