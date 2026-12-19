<div class="space-y-6">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-end">
        <x-input
            name="search"
            label="Cari request custom"
            type="search"
            placeholder="ID (#REQ-...), nama pemesan, no. HP, atau deskripsi"
            wire:model.live.debounce.300ms="search"
            class="flex-1"
        />
        <div class="lg:w-64">
            <x-input name="status" label="Status Request" type="select" wire:model.live="status">
                <option value="">Semua status</option>
                @foreach ($statuses as $item)
                    <option value="{{ $item->value }}">{{ $item->label() }}</option>
                @endforeach
            </x-input>
        </div>
    </div>

    <x-card padding="none" wire:loading.class="opacity-60">
        @if ($requests->isEmpty())
            <x-empty-state :message="$filtered ? 'Tidak ada request custom yang cocok dengan filter.' : 'Belum ada request custom masuk.'">
                @if ($filtered)
                    <x-button variant="secondary" wire:click="resetFilters">Hapus Filter</x-button>
                @endif
            </x-empty-state>
        @else
            {{-- Mobile (< md) --}}
            <ul class="divide-y divide-line-soft md:hidden">
                @foreach ($requests as $req)
                    <li wire:key="custom-req-mobile-{{ $req->id }}" class="space-y-3 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <a href="{{ route('admin.custom-requests.show', $req) }}" class="code text-burgundy hover:underline">#REQ-{{ $req->id }}</a>
                                <p class="font-bold text-ink">{{ $req->guest_name }}</p>
                                <p class="text-xs text-muted">{{ $req->category?->name ?? '-' }} · {{ $req->created_at?->translatedFormat('j M Y') }}</p>
                            </div>
                            <x-status-badge :status="$req->status" />
                        </div>

                        <p class="text-sm text-muted line-clamp-2">{{ $req->description }}</p>

                        <div class="flex items-center justify-between gap-3">
                            @if ($req->offered_price)
                                <x-price :amount="$req->offered_price" />
                            @else
                                <span class="text-xs text-muted">Belum ada penawaran</span>
                            @endif

                            <x-button variant="secondary" size="sm" :href="route('admin.custom-requests.show', $req)">
                                Lihat Detail
                            </x-button>
                        </div>
                    </li>
                @endforeach
            </ul>

            {{-- Desktop (md+) --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full min-w-[780px] text-left text-sm">
                    <thead class="bg-mist text-[13px] font-bold uppercase text-burgundy">
                        <tr>
                            <th scope="col" class="px-6 py-4">ID</th>
                            <th scope="col" class="px-4 py-4">Pemesan</th>
                            <th scope="col" class="px-4 py-4">Kategori</th>
                            <th scope="col" class="px-4 py-4">Ringkasan</th>
                            <th scope="col" class="px-4 py-4">Penawaran</th>
                            <th scope="col" class="px-4 py-4">Status</th>
                            <th scope="col" class="px-6 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-soft">
                        @foreach ($requests as $req)
                            <tr wire:key="custom-req-row-{{ $req->id }}" class="hover:bg-canvas/50">
                                <td class="whitespace-nowrap px-6 py-4">
                                    <a href="{{ route('admin.custom-requests.show', $req) }}" class="code text-burgundy hover:underline">#REQ-{{ $req->id }}</a>
                                </td>
                                <td class="px-4 py-4">
                                    <p class="font-bold text-ink">{{ $req->guest_name }}</p>
                                    <p class="text-xs text-muted">{{ $req->phone }}</p>
                                </td>
                                <td class="px-4 py-4 text-ink">{{ $req->category?->name ?? '-' }}</td>
                                <td class="max-w-xs px-4 py-4 text-muted">
                                    <p class="line-clamp-2">{{ $req->description }}</p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4">
                                    @if ($req->offered_price)
                                        <x-price :amount="$req->offered_price" />
                                    @else
                                        <span class="text-xs text-muted">—</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-4">
                                    <x-status-badge :status="$req->status" />
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    <x-button variant="secondary" size="sm" :href="route('admin.custom-requests.show', $req)">
                                        Detail
                                    </x-button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($requests->hasPages())
                <div class="border-t border-line-soft px-6 py-4">
                    {{ $requests->links('admin.partials.pagination') }}
                </div>
            @endif
        @endif
    </x-card>
</div>
