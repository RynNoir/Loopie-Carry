{{-- Contoh semua komponen; hanya di lokal, dihapus di F15. --}}
@extends('layouts.shop')

@section('title', 'Style Guide')
@section('back', url('/'))

@php
    $colors = ['canvas' => 'bg-canvas', 'surface' => 'bg-surface', 'mist' => 'bg-mist', 'burgundy' => 'bg-burgundy', 'burgundy-deep' => 'bg-burgundy-deep', 'rose' => 'bg-rose', 'ink' => 'bg-ink', 'muted' => 'bg-muted', 'line' => 'bg-line', 'line-soft' => 'bg-line-soft'];
    $icons = ['home', 'storefront', 'receipt_long', 'person', 'search', 'shopping_bag', 'favorite', 'star', 'tune', 'delete', 'location_on', 'local_shipping', 'qr_code_2', 'check_circle', 'schedule', 'autorenew', 'warning', 'auto_awesome'];
@endphp

@section('content')
    <div class="container-page space-y-12 py-10">
        <div>
            <p class="overline-text">Contoh komponen</p>
            <h1 class="heading h1 mt-2">Style Guide</h1>
        </div>

        <section class="space-y-4">
            <h2 class="heading h2">Warna</h2>
            <ul class="grid grid-cols-2 gap-3 sm:grid-cols-5">
                @foreach ($colors as $name => $class)
                    <li class="card p-3 text-sm"><span class="{{ $class }} mb-2 block h-14 rounded-input border border-line"></span>{{ $name }}</li>
                @endforeach
            </ul>
        </section>

        <section class="space-y-4">
            <h2 class="heading h2">Tipografi</h2>
            <p class="heading display">Display Fraunces</p>
            <p class="heading h1">Judul halaman</p>
            <p class="heading h2">Judul section</p>
            <p class="heading h3">Judul kartu</p>
            <p>Teks isi DM Sans. Setiap rajutan punya cerita.</p>
            <p class="text-sm text-muted">Teks kecil dan keterangan</p>
            <p class="code">#LC-2041</p>
        </section>

        <section class="space-y-4">
            <h2 class="heading h2">Logo</h2>
            <div class="flex flex-wrap items-center gap-6">
                <img src="{{ asset('brand/loopie-logo-horizontal.svg') }}" alt="Logo horizontal" class="h-12">
                <img src="{{ asset('brand/loopie-logo-stacked.svg') }}" alt="Logo bertumpuk" class="h-20">
                <span class="rounded-card bg-burgundy p-5"><img src="{{ asset('brand/loopie-logo-horizontal-reverse.svg') }}" alt="Logo di latar gelap" class="h-10"></span>
            </div>
        </section>

        <section class="space-y-4">
            <h2 class="heading h2">Tombol</h2>
            <div class="flex flex-wrap gap-3">
                <x-button>Tambah ke Keranjang</x-button>
                <x-button icon="shopping_bag">Dengan ikon</x-button>
                <x-button variant="secondary">Tanya via WA</x-button>
                <x-button variant="soft" icon="add">Tambah Opsi</x-button>
                <x-button variant="danger" icon="delete">Hapus</x-button>
                <x-button disabled>Nonaktif</x-button>
                <x-button size="sm">Kecil</x-button>
            </div>
            <div class="on-dark flex flex-wrap items-center gap-4 rounded-card bg-burgundy p-6">
                <h3 class="heading h3">Latar gelap</h3>
                <x-button variant="on-dark" href="#">Ajukan Pesanan Custom</x-button>
            </div>
        </section>

        <section class="space-y-4">
            <h2 class="heading h2">Label & badge</h2>
            <div class="flex flex-wrap gap-2">
                @foreach (App\Enums\ProductType::cases() as $type)
                    <x-type-label :type="$type" />
                @endforeach
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach (App\Enums\OrderStatus::cases() as $status)
                    <x-status-badge :status="$status" />
                @endforeach
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach (App\Enums\PaymentStatus::cases() as $status)
                    <x-status-badge :status="$status" />
                @endforeach
                <x-badge color="success" icon="check_circle">Dengan ikon</x-badge>
            </div>
        </section>

        <section class="space-y-4">
            <h2 class="heading h2">Chip & opsi</h2>
            <div class="flex flex-wrap gap-2">
                <button type="button" class="chip chip-active">Semua</button>
                <button type="button" class="chip"><x-icon.loopie name="kategori-tas" size="20" />Tas</button>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" class="option option-selected">750ml</button>
                <button type="button" class="option">Tali Panjang (+Rp5.000)</button>
            </div>
        </section>

        <section class="space-y-4">
            <h2 class="heading h2">Harga, banner, kartu</h2>
            <p class="flex items-baseline gap-4"><x-price :amount="55000" /><x-price :amount="128000" large /></p>
            <x-info-banner icon="loopie:estimasi-pengerjaan">Estimasi pengerjaan 4–7 hari · DP 50%</x-info-banner>
            <x-card title="Ringkasan Pesanan"><p>Isi kartu.</p></x-card>
        </section>

        <section class="space-y-4">
            <h2 class="heading h2">Form</h2>
            <x-card class="max-w-xl">
                <div class="space-y-5">
                    <x-input name="contoh_nama" label="Nama" placeholder="Nama lengkap" hint="Sesuai nama penerima paket." />
                    <x-input name="contoh_kategori" label="Kategori" type="select"><option>Tas</option><option>Sarung Tumbler</option></x-input>
                    <x-input name="contoh_deskripsi" label="Deskripsi" type="textarea" placeholder="Ceritakan rajutan impianmu" />
                    <label class="flex min-h-11 cursor-pointer items-center gap-3"><input type="checkbox" class="checkbox" checked> Saya menyetujui Kebijakan Pre-order.</label>
                </div>
            </x-card>
        </section>

        <section class="space-y-4">
            <h2 class="heading h2">Ikon</h2>
            <div class="flex flex-wrap gap-5 text-burgundy">
                @foreach ($icons as $icon)
                    <x-icon :name="$icon" />
                @endforeach
                <x-icon name="favorite" fill />
                <x-icon name="star" fill />
            </div>
            <div class="flex flex-wrap gap-5 text-burgundy">
                @foreach (glob(resource_path('svg/icons/*.svg')) as $file)
                    <x-icon.loopie :name="basename($file, '.svg')" size="32" />
                @endforeach
            </div>
        </section>

        <section class="space-y-4" x-data>
            <h2 class="heading h2">Toast & keadaan kosong</h2>
            <div class="flex flex-wrap gap-3">
                <x-button x-on:click="$dispatch('toast', { message: 'Yay, masuk keranjang!' })">Toast sukses</x-button>
                <x-button variant="secondary" x-on:click="$dispatch('toast', { message: 'Ongkir belum bisa dihitung.', type: 'error' })">Toast gagal</x-button>
            </div>
            <x-card><x-empty-state message="Keranjangmu masih kosong."><x-button href="#">Lihat Katalog</x-button></x-empty-state></x-card>
        </section>
    </div>
@endsection
