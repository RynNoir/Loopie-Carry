<form wire:submit="save" class="space-y-6">
    <x-info-banner icon="info">
        Perubahan di halaman ini langsung berlaku ke perhitungan DP, kuota pre-order, ongkir, halaman FAQ, dan batas waktu pembayaran.
    </x-info-banner>

    <div class="grid gap-6 xl:grid-cols-2">
        {{-- Kartu 1: Aturan Pre-order & Pengiriman --}}
        <x-card title="Aturan Pre-order &amp; Pengiriman" class="space-y-5">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-input
                    name="dp_percent"
                    label="Persentase DP (%)"
                    type="number"
                    min="1"
                    max="100"
                    inputmode="numeric"
                    wire:model="dp_percent"
                    hint="Berlaku untuk produk pre-order dan custom."
                />
                <x-input
                    name="weekly_preorder_quota"
                    label="Kuota Pre-order / Minggu"
                    type="number"
                    min="1"
                    inputmode="numeric"
                    wire:model="weekly_preorder_quota"
                    hint="Jumlah maksimal pesanan pre-order per minggu."
                />
                <x-input
                    name="dp_expiry_hours"
                    label="Batas Bayar DP (Jam)"
                    type="number"
                    min="1"
                    inputmode="numeric"
                    wire:model="dp_expiry_hours"
                />
                <x-input
                    name="remaining_expiry_days"
                    label="Batas Pelunasan (Hari)"
                    type="number"
                    min="1"
                    inputmode="numeric"
                    wire:model="remaining_expiry_days"
                    hint="Dihitung setelah foto hasil dikirim."
                />
                <x-input
                    name="free_revisions"
                    label="Revisi Gratis (Kali)"
                    type="number"
                    min="0"
                    inputmode="numeric"
                    wire:model="free_revisions"
                />
                <x-input
                    name="packaging_weight_gram"
                    label="Berat Kemasan (Gram)"
                    type="number"
                    min="0"
                    inputmode="numeric"
                    wire:model="packaging_weight_gram"
                    hint="Ditambahkan ke total berat produk saat hitung ongkir."
                />
            </div>

            <x-input
                name="cancellation_policy"
                label="Kebijakan Pembatalan"
                type="textarea"
                rows="3"
                wire:model="cancellation_policy"
                placeholder="Tulis aturan pengembalian atau hangusnya DP saat pembatalan"
            />
        </x-card>

        {{-- Kartu 2: Kontak & Alamat Asal Pengiriman --}}
        <x-card title="Kontak &amp; Asal Pengiriman" class="space-y-5">
            <x-input
                name="admin_whatsapp"
                label="Nomor WhatsApp Admin"
                type="tel"
                inputmode="numeric"
                placeholder="6281234567890"
                wire:model="admin_whatsapp"
                hint="Gunakan format 628xxxxxxxxxx (angka 0 di depan otomatis diubah ke 62)."
            />

            <x-input
                name="origin_address"
                label="Alamat Lengkap Asal Toko"
                type="textarea"
                rows="3"
                wire:model="origin_address"
                placeholder="Contoh: Jl. Kaliurang Km 7, Sleman, DI Yogyakarta"
            />

            <div class="space-y-3 rounded-input border border-line bg-canvas p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-[15px] font-bold text-ink">Lokasi Asal Pengiriman (RajaOngkir)</span>
                    @if ($origin_destination_id !== '')
                        <button type="button" wire:click="clearDestination" class="text-sm font-bold text-danger-fg hover:underline">Hapus Pilihan</button>
                    @endif
                </div>

                @if ($origin_destination_id !== '')
                    <div class="flex items-start gap-2 rounded-input border border-burgundy bg-mist px-4 py-3 text-sm text-burgundy">
                        <x-icon name="location_on" :size="20" class="mt-0.5 shrink-0" />
                        <div class="min-w-0">
                            <p class="font-bold">{{ $origin_destination_label !== '' ? $origin_destination_label : 'ID Lokasi Tersimpan' }}</p>
                            <p class="code text-xs">ID Tujuan: {{ $origin_destination_id }}</p>
                        </div>
                    </div>
                @else
                    <p class="text-sm text-muted">Belum ada kecamatan/kota asal dipilih. Cari kecamatan di bawah untuk mengaktifkan hitung ongkir otomatis.</p>
                @endif

                <x-input
                    name="destinationSearch"
                    label="Cari Kecamatan / Kota Asal"
                    type="search"
                    placeholder="Ketik minimal 2 huruf, mis. Depok Sleman"
                    wire:model.live.debounce.350ms="destinationSearch"
                    class="[&_.input]:bg-white"
                />

                @if ($destinationResults !== [])
                    <ul class="max-h-56 divide-y divide-line-soft overflow-y-auto rounded-input border border-line bg-white" role="listbox" aria-label="Pilihan lokasi asal">
                        @foreach ($destinationResults as $destIndex => $dest)
                            <li wire:key="dest-{{ $dest['id'] }}-{{ $destIndex }}">
                                <button
                                    type="button"
                                    wire:click="selectDestination({{ $destIndex }})"
                                    class="flex w-full items-center justify-between gap-3 px-4 py-3 text-left text-sm transition hover:bg-mist"
                                >
                                    <span class="font-medium text-ink">{{ $dest['label'] }}</span>
                                    <span class="code shrink-0 text-xs text-muted">#{{ $dest['id'] }}</span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                @elseif ($destinationSearched)
                    <p class="text-sm text-muted">Lokasi tidak ditemukan atau API RajaOngkir belum diisi di <code>.env</code>.</p>
                @endif

                <x-input
                    name="origin_destination_id"
                    label="ID Lokasi Asal (RajaOngkir)"
                    placeholder="Terisi otomatis saat memilih dari hasil pencarian"
                    wire:model="origin_destination_id"
                    class="[&_.input]:bg-white"
                    hint="Bisa juga diisi manual jika sudah mengetahui ID lokasi RajaOngkir."
                />
            </div>
        </x-card>
    </div>

    {{-- Kartu 3: Rekening Transfer & QRIS --}}
    <x-card title="Rekening Transfer &amp; QRIS" class="space-y-6">
        <div class="grid gap-6 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
            <div class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-[15px] font-bold text-ink">Daftar Rekening Bank</h3>
                        <p class="text-sm text-muted">Ditampilkan ke pembeli saat memilih pembayaran transfer manual.</p>
                    </div>
                    <x-button variant="soft" size="sm" icon="add" wire:click="addBankAccount">Tambah Rekening</x-button>
                </div>

                @error('bank_accounts')
                    <p role="alert" class="text-sm text-danger-fg">{{ $message }}</p>
                @enderror

                <div class="space-y-3">
                    @foreach ($bank_accounts as $index => $account)
                        <div wire:key="bank-account-{{ $index }}" class="rounded-input border border-line bg-canvas p-4">
                            <div class="grid gap-3 sm:grid-cols-[minmax(0,0.8fr)_minmax(0,1fr)_minmax(0,1.1fr)_44px] sm:items-start">
                                <x-input
                                    :name="'bank_accounts.'.$index.'.bank'"
                                    label="Bank"
                                    placeholder="BCA"
                                    wire:model="bank_accounts.{{ $index }}.bank"
                                    class="[&_.input]:bg-white [&_.input]:px-4"
                                />
                                <x-input
                                    :name="'bank_accounts.'.$index.'.number'"
                                    label="No. Rekening"
                                    inputmode="numeric"
                                    placeholder="1234567890"
                                    wire:model="bank_accounts.{{ $index }}.number"
                                    class="[&_.input]:bg-white [&_.input]:px-4"
                                />
                                <x-input
                                    :name="'bank_accounts.'.$index.'.name'"
                                    label="Atas Nama"
                                    placeholder="Loopie Carry"
                                    wire:model="bank_accounts.{{ $index }}.name"
                                    class="[&_.input]:bg-white [&_.input]:px-4"
                                />
                                <button
                                    type="button"
                                    wire:click="removeBankAccount({{ $index }})"
                                    @disabled(count($bank_accounts) <= 1)
                                    class="icon-btn text-danger-fg disabled:opacity-40 sm:mt-8"
                                    aria-label="Hapus rekening {{ $index + 1 }}"
                                >
                                    <x-icon name="delete" />
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="space-y-4">
                <div>
                    <h3 class="text-[15px] font-bold text-ink">Gambar QRIS Toko</h3>
                    <p class="text-sm text-muted">Opsional. Diubah otomatis ke WebP untuk halaman bayar manual.</p>
                </div>

                @if ($qrisUrl)
                    <div class="space-y-3 rounded-input border border-line bg-canvas p-4">
                        <img src="{{ $qrisUrl }}" alt="Pratinjau QRIS Loopie Carry" class="mx-auto max-h-64 w-auto rounded-input border border-line bg-white object-contain p-2">
                        <div class="flex justify-center">
                            <x-button variant="danger" size="sm" icon="delete" wire:click="removeQrisImage">Hapus QRIS</x-button>
                        </div>
                    </div>
                @endif

                <label for="qrisUpload" class="flex min-h-36 cursor-pointer flex-col items-center justify-center gap-2 rounded-input border border-dashed border-line bg-canvas p-5 text-center transition hover:border-burgundy hover:bg-mist/40">
                    <x-icon name="qr_code_2" :size="32" class="text-burgundy" />
                    <span class="text-sm font-bold text-burgundy">Ketuk untuk unggah gambar QRIS (JPG/PNG/WebP)</span>
                    <span class="text-xs text-muted">Maksimal 5 MB</span>
                    <input id="qrisUpload" type="file" accept="image/jpeg,image/png,image/webp" wire:model="qrisUpload" class="sr-only">
                </label>

                <div wire:loading wire:target="qrisUpload" class="text-sm font-bold text-burgundy">
                    Mengunggah pratinjau QRIS…
                </div>

                @error('qrisUpload')
                    <p role="alert" class="text-sm text-danger-fg">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </x-card>

    <div class="sticky bottom-0 z-20 -mx-4 -mb-4 mt-6 flex gap-3 border-t border-line bg-white p-4 lg:-mx-10 lg:-mb-10 lg:justify-end lg:px-10">
        <x-button variant="secondary" :href="route('admin.dashboard')" class="flex-1 max-lg:px-3 lg:flex-none">Kembali</x-button>
        <x-button type="submit" class="flex-1 max-lg:px-3 lg:flex-none" wire:loading.attr="disabled">Simpan Pengaturan</x-button>
    </div>
</form>
