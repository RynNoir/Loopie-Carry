<section class="bg-canvas py-6 sm:py-10 lg:py-12">
    <div class="container-page max-w-4xl space-y-8">
        {{-- Panel Hero Mist --}}
        <div class="rounded-card border border-line bg-mist p-6 sm:p-8 lg:p-10 space-y-4">
            <p class="overline-text inline-flex items-center gap-2">
                <x-icon name="loopie:pesan-custom" :size="18" class="text-burgundy" />
                Layanan Custom Handmade
            </p>
            <h1 class="heading h1">Wujudkan Rajutan Impianmu</h1>
            <p class="max-w-2xl text-sm text-muted sm:text-base">
                Punya ide rajutan sendiri? Ceritakan keinginanmu, unggah foto inspirasi, dan kami akan membantu mewujudkannya.
            </p>
            <div class="inline-flex items-center gap-2.5 rounded-input border border-line bg-canvas px-4 py-2.5 text-sm font-bold text-burgundy">
                <x-icon name="schedule" :size="18" />
                <span>Admin akan mengirimkan penawaran harga dalam 1x24 jam.</span>
            </div>
        </div>

        @if ($submittedRequestId)
            <div role="status" class="card border-ready-fg/30 bg-ready-bg/40 p-5 sm:p-6 space-y-3">
                <div class="flex items-start gap-3">
                    <x-icon name="check_circle" :size="22" class="mt-0.5 shrink-0 text-ready-fg" fill />
                    <div class="min-w-0 flex-1">
                        <p class="font-bold text-ready-fg">
                            Request #REQ-{{ $submittedRequestId }} berhasil dikirim!
                        </p>
                        <p class="mt-1 text-sm text-ink">
                            Simpan tautan penawaran di bawah ini atau tunggu pesan WhatsApp dari admin setelah penawaran selesai dihitung.
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-3">
                    <x-button size="sm" :href="$submittedOfferUrl">Lihat Status & Penawaran</x-button>
                    <x-wa-button size="sm" :message="'Halo Loopie Carry, saya baru mengirim request custom #REQ-' . $submittedRequestId . '.'">
                        Tanya Admin via WA
                    </x-wa-button>
                </div>
            </div>
        @endif

        {{-- Kartu Form Request Custom --}}
        <form wire:submit="submit" class="card p-6 sm:p-8 space-y-5">
            <x-input name="categoryId" label="Kategori Produk" type="select" wire:model="categoryId" required>
                <option value="">Pilih kategori produk</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </x-input>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-input name="guestName" label="Nama Pemesan" wire:model="guestName" placeholder="Contoh: Tania Wijaya" required />
                <x-input name="phone" label="Nomor WhatsApp" type="tel" wire:model="phone" placeholder="0812-3456-7890" required />
            </div>

            <x-input name="description" label="Deskripsi Keinginan" type="textarea" wire:model="description"
                placeholder="Ceritakan model, motif, panjang tali, atau detail khusus yang kamu mau..." required />

            {{-- Pilihan Warna --}}
            <div class="space-y-3">
                <label for="colors" class="label mb-0">Warna yang Diinginkan</label>
                <div class="flex flex-wrap gap-2">
                    @foreach ($colorPresets as $preset)
                        @php
                            $isActive = $preset === 'Lainnya'
                                ? ($colors !== '' && ! in_array($colors, array_slice($colorPresets, 0, -1), true))
                                : $colors === $preset;
                        @endphp
                        <button type="button"
                            wire:click="selectColorPreset('{{ $preset }}')"
                            @class(['chip', 'chip-active' => $isActive, 'hover:border-burgundy' => ! $isActive])>
                            {{ $preset }}
                        </button>
                    @endforeach
                </div>
                <input id="colors" type="text" wire:model="colors" placeholder="Tulis warna yang diinginkan, mis. Dusty Pink & Cream"
                    @class(['input', 'input-error' => $errors->has('colors')]) />
                @error('colors')
                    <p role="alert" class="text-sm text-danger-fg">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-input name="sizeNote" label="Ukuran" wire:model="sizeNote" placeholder="Contoh: 25 x 20 cm atau 750ml" />
                <x-input name="neededBy" label="Tanggal Dibutuhkan" type="date" wire:model="neededBy" />
            </div>

            {{-- Upload Gambar Referensi (Maks 3) --}}
            <div>
                <p class="label">Upload Gambar Referensi (Maks. 3 gambar)</p>

                <label for="custom-photos-input"
                    class="flex min-h-32 cursor-pointer flex-col items-center justify-center gap-2 rounded-input border-2 border-dashed border-line bg-canvas p-5 text-center transition hover:border-burgundy">
                    <x-icon name="add_photo_alternate" :size="28" class="text-burgundy" />
                    <span class="text-sm font-bold text-ink">Ketuk untuk unggah foto inspirasi (JPG/PNG/WebP)</span>
                    <span class="text-xs text-muted">Maksimal 3 gambar, masing-masing maks. 5 MB</span>
                    <input id="custom-photos-input" type="file" wire:model="newPhotos" multiple accept="image/png,image/jpeg,image/webp" class="sr-only">
                </label>

                <div wire:loading wire:target="newPhotos" class="mt-2 text-xs font-bold text-burgundy">
                    Mengunggah pratinjau foto…
                </div>

                @if ($photos !== [])
                    <div class="mt-3 flex flex-wrap gap-3">
                        @foreach ($photos as $index => $photo)
                            <div wire:key="custom-photo-{{ $index }}" class="relative size-20 overflow-hidden rounded-[12px] border border-line bg-mist">
                                <img src="{{ $photo->temporaryUrl() }}" alt="Referensi {{ $index + 1 }}" class="h-full w-full object-cover">
                                <button type="button"
                                    wire:click="removePhoto({{ $index }})"
                                    aria-label="Hapus foto {{ $index + 1 }}"
                                    class="absolute right-1 top-1 inline-flex size-6 items-center justify-center rounded-full bg-burgundy text-white hover:bg-burgundy-deep">
                                    <x-icon name="close" :size="14" />
                                </button>
                            </div>
                        @endforeach
                    </div>
                @endif

                @error('newPhotos')
                    <p role="alert" class="mt-2 text-sm text-danger-fg">{{ $message }}</p>
                @enderror
                @error('newPhotos.*')
                    <p role="alert" class="mt-2 text-sm text-danger-fg">{{ $message }}</p>
                @enderror
                @error('photos')
                    <p role="alert" class="mt-2 text-sm text-danger-fg">{{ $message }}</p>
                @enderror
                @error('photos.*')
                    <p role="alert" class="mt-2 text-sm text-danger-fg">{{ $message }}</p>
                @enderror
            </div>

            {{-- Persetujuan Kebijakan --}}
            <div class="pt-1">
                <label for="agreedPolicy" class="flex items-start gap-3 cursor-pointer">
                    <input id="agreedPolicy" type="checkbox" wire:model="agreedPolicy" class="checkbox mt-0.5">
                    <span class="text-sm text-ink">
                        Saya sudah membaca
                        <a href="{{ menu_url('faq') }}" target="_blank" rel="noopener" class="link">Kebijakan Pre-order</a>
                        (DP {{ $dpPercent }}%, revisi desain 1x, batas pelunasan, dan pembatalan).
                    </span>
                </label>
                @error('agreedPolicy')
                    <p role="alert" class="mt-2 text-sm text-danger-fg">{{ $message }}</p>
                @enderror
            </div>

            <x-button type="submit" wire:loading.attr="disabled" wire:target="submit,newPhotos" class="w-full">
                <span wire:loading.remove wire:target="submit">Kirim Request</span>
                <span wire:loading wire:target="submit">Mengirim…</span>
            </x-button>
        </form>

        {{-- Request Custom Saya (dari sesi / akun) --}}
        @if ($recentRequests->isNotEmpty())
            <div class="space-y-4 pt-2">
                <h2 class="heading h2">Request Custom Saya</h2>

                @foreach ($recentRequests as $entry)
                    @php
                        $req = $entry['model'];
                    @endphp
                    <div wire:key="my-custom-req-{{ $req->id }}" class="card p-5 sm:p-6 space-y-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <span class="code text-muted">#REQ-{{ $req->id }}</span>
                                <h3 class="mt-0.5 text-base font-bold text-ink sm:text-lg">
                                    {{ $req->category?->name ?? 'Custom' }} — {{ \Illuminate\Support\Str::limit($req->description, 60) }}
                                </h3>
                            </div>
                            <x-status-badge :status="$req->status" />
                        </div>

                        @include('shop.partials.custom-progress', ['customReq' => $req])

                        @if ($req->offered_price)
                            <div class="flex flex-wrap items-baseline justify-between gap-3 rounded-input border border-line bg-canvas px-4 py-3">
                                <span class="text-sm text-muted">Estimasi Harga Total</span>
                                <x-price :amount="$req->offered_price" large />
                            </div>
                        @endif

                        <div class="flex flex-wrap gap-3">
                            <x-wa-button class="flex-1 sm:flex-none"
                                :message="'Halo Loopie Carry, saya mau tanya request custom #REQ-' . $req->id . '.'">
                                Tanya Admin
                            </x-wa-button>

                            @if ($req->status === \App\Enums\CustomRequestStatus::PenawaranDikirim)
                                <x-button :href="$entry['offer_url']" class="flex-1 sm:flex-none">
                                    Setujui & Bayar DP
                                </x-button>
                            @else
                                <x-button variant="soft" :href="$entry['offer_url']" class="flex-1 sm:flex-none">
                                    Lihat Detail
                                </x-button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
