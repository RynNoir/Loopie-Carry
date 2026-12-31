<section class="bg-canvas py-6 sm:py-10 lg:py-12">
    <div class="container-page max-w-4xl space-y-6">
        @include('shop.account.partials.nav')

        {{-- Ringkasan Cepat --}}
        <div class="grid gap-4 sm:grid-cols-3">
            <a href="{{ route('account.orders') }}" class="card p-5 transition hover:border-burgundy">
                <p class="text-xs font-bold uppercase tracking-wider text-muted">Pesanan Saya</p>
                <p class="font-display mt-1 text-3xl font-bold text-burgundy">{{ $ordersCount }}</p>
                <p class="mt-1 text-xs font-bold text-burgundy underline underline-offset-4">Lihat riwayat</p>
            </a>

            <a href="{{ route('account.custom-requests') }}" class="card p-5 transition hover:border-burgundy">
                <p class="text-xs font-bold uppercase tracking-wider text-muted">Request Custom</p>
                <p class="font-display mt-1 text-3xl font-bold text-burgundy">{{ $customCount }}</p>
                <p class="mt-1 text-xs font-bold text-burgundy underline underline-offset-4">Lihat penawaran</p>
            </a>

            <a href="{{ route('account.addresses') }}" class="card p-5 transition hover:border-burgundy">
                <p class="text-xs font-bold uppercase tracking-wider text-muted">Alamat Tersimpan</p>
                <p class="font-display mt-1 text-3xl font-bold text-burgundy">{{ $addressesCount }}</p>
                <p class="mt-1 text-xs font-bold text-burgundy underline underline-offset-4">Kelola alamat</p>
            </a>
        </div>

        <div class="grid gap-6 lg:grid-cols-2 lg:items-start">
            {{-- Form Profil --}}
            <form wire:submit="saveProfile" class="card p-5 sm:p-6 space-y-4">
                <h2 class="heading h3">Data Profil</h2>

                <x-input name="name" label="Nama Lengkap" wire:model="name" required />
                <x-input name="email" label="Email" type="email" wire:model="email" required />
                <x-input name="phone" label="Nomor WhatsApp / HP" type="tel" wire:model="phone" placeholder="0812-3456-7890" />

                <x-button type="submit" wire:loading.attr="disabled" wire:target="saveProfile" class="w-full">
                    <span wire:loading.remove wire:target="saveProfile">Simpan Profil</span>
                    <span wire:loading wire:target="saveProfile">Menyimpan…</span>
                </x-button>
            </form>

            {{-- Form Ubah Kata Sandi --}}
            <form wire:submit="updatePassword" class="card p-5 sm:p-6 space-y-4">
                <h2 class="heading h3">Ubah Kata Sandi</h2>

                <x-input name="currentPassword" label="Kata Sandi Saat Ini" type="password" wire:model="currentPassword" required />
                <x-input name="newPassword" label="Kata Sandi Baru" type="password" wire:model="newPassword" hint="Minimal 8 karakter." required />
                <x-input name="newPasswordConfirmation" label="Ulangi Kata Sandi Baru" type="password" wire:model="newPasswordConfirmation" required />

                <x-button type="submit" variant="secondary" wire:loading.attr="disabled" wire:target="updatePassword" class="w-full">
                    <span wire:loading.remove wire:target="updatePassword">Perbarui Kata Sandi</span>
                    <span wire:loading wire:target="updatePassword">Memperbarui…</span>
                </x-button>
            </form>
        </div>
    </div>
</section>
