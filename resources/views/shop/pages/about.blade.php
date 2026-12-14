@extends('layouts.shop')

@section('title', 'Tentang Kami')
@section('description', 'Cerita di balik Loopie Carry, UMKM rajutan handmade dengan slogan Handmade, Unique, Made for You.')
@section('back', route('home'))

@php
    $pillars = [
        [
            'icon' => 'loopie:kategori-tas',
            'title' => 'Dirajut Tangan Penuh Ketelitian',
            'desc' => 'Setiap produk dibuat manual dengan jarum hakpen dan benang katun pilihan sehingga kuat, rapi, dan punya karakter unik.',
        ],
        [
            'icon' => 'loopie:pesan-custom',
            'title' => 'Transparan dari Opsi hingga DP',
            'desc' => "Estimasi waktu pengerjaan dan DP {$dpPercent}% ditampilkan jelas sejak awal, termasuk foto hasil jadi sebelum pelunasan.",
        ],
        [
            'icon' => 'local_shipping',
            'title' => 'Siap Kirim ke Mana Saja',
            'desc' => 'Mendukung pengiriman ke seluruh Indonesia dengan perhitungan ongkir otomatis dan pemantauan status pesanan.',
        ],
    ];
@endphp

@section('content')
    <section class="bg-mist py-10 lg:py-16">
        <div class="container-page grid items-center gap-8 lg:grid-cols-12 lg:gap-12">
            <div class="lg:col-span-7">
                <p class="overline-text">Tentang Loopie Carry</p>
                <h1 class="heading display mt-2">Handmade, Unique, Made for You.</h1>
                <p class="mt-4 max-w-2xl text-muted">
                    Loopie Carry lahir dari kecintaan pada kerajinan rajut tangan UMKM Indonesia. Kami merajut aksesori sehari-hari—mulai dari gantungan kunci, sarung tumbler, tas, kupluk & peci, sarung kipas, hingga karpet bunga—dengan warna dan detail yang bisa disesuaikan kepribadianmu.
                </p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <x-button :href="menu_url('catalog')">Jelajahi Katalog</x-button>
                    <x-wa-button message="Halo Loopie Carry, saya ingin kenalan dan tanya soal produk rajutan.">
                        Hubungi via WA
                    </x-wa-button>
                </div>
            </div>

            <div class="lg:col-span-5">
                <div class="card flex flex-col items-center justify-center bg-surface p-8 text-center lg:p-10">
                    <img src="{{ asset('brand/loopie-logo-stacked.svg') }}" alt="Logo Loopie Carry" width="200" height="160" class="h-32 w-auto">
                    <p class="mt-5 text-sm text-muted">
                        Setiap tusuk rantai dirangkai satu per satu dengan penuh ketelatenan agar menjadi barang kesayanganmu.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <section class="section bg-canvas">
        <div class="container-page">
            <h2 class="heading h2 text-center">Nilai yang Kami Pegang</h2>

            <div class="mt-8 grid gap-5 md:grid-cols-3 lg:gap-6">
                @foreach ($pillars as $pillar)
                    <div class="card p-6">
                        <div class="inline-flex size-12 items-center justify-center rounded-full bg-mist text-burgundy">
                            <x-icon :name="$pillar['icon']" :size="24" />
                        </div>
                        <h3 class="heading h3 mt-4">{{ $pillar['title'] }}</h3>
                        <p class="mt-2 text-sm text-muted">{{ $pillar['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
