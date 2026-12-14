@extends('layouts.shop')

@section('title', 'FAQ & Kebijakan')
@section('description', 'Informasi lengkap aturan pre-order, pembayaran DP, pengiriman, dan cara perawatan rajutan handmade Loopie Carry.')
@section('back', route('home'))

@php
    $sections = [
        [
            'title' => 'Aturan Pre-order & Pesanan Custom',
            'icon' => 'loopie:estimasi-pengerjaan',
            'items' => [
                [
                    'q' => 'Berapa DP yang harus dibayar untuk pre-order dan custom?',
                    'a' => "Pembelian produk pre-order maupun custom cukup membayar DP {$dpPercent}% dari harga produk (belum termasuk ongkir). Sisa {$remainingPercent}% dan ongkir dibayarkan saat pelunasan setelah foto hasil jadi dikirim.",
                ],
                [
                    'q' => 'Berapa lama estimasi pengerjaan produk?',
                    'a' => 'Gantungan kunci ± 2–3 hari, sarung tumbler atau kipas ± 4–7 hari, kupluk & peci ± 5–7 hari, tas ± 7–14 hari, dan karpet bunga ± 14–21 hari sesuai antrean produksi.',
                ],
                [
                    'q' => 'Apakah ada batas kuota pre-order mingguan?',
                    'a' => "Ya. Untuk menjaga kualitas rajutan handmade, kami membatasi kuota maksimal {$weeklyQuota} pesanan pre-order per minggu.",
                ],
                [
                    'q' => 'Berapa kali revisi desain yang bisa diajukan?',
                    'a' => "Kamu berhak mendapatkan {$freeRevisions}x revisi gratis pada tahap desain sebelum proses produksi rajutan dimulai.",
                ],
                [
                    'q' => 'Berapa batas waktu pembayaran DP dan pelunasan?',
                    'a' => "Pembayaran DP wajib diselesaikan dalam {$dpExpiryHours} jam setelah checkout, jika lewat maka pesanan otomatis kedaluwarsa. Untuk pelunasan, batas waktunya {$remainingExpiryDays} hari setelah foto hasil jadi dikirim.",
                ],
                [
                    'q' => 'Bagaimana kebijakan pembatalan pesanan?',
                    'a' => $cancellationPolicy,
                ],
            ],
        ],
        [
            'title' => 'Pembayaran',
            'icon' => 'payments',
            'items' => [
                [
                    'q' => 'Metode pembayaran apa saja yang tersedia?',
                    'a' => 'Saat ini pembayaran dilakukan melalui transfer bank / QRIS resmi Loopie Carry dengan mengunggah bukti transfer pada halaman pembayaran, lalu diverifikasi oleh admin.',
                ],
                [
                    'q' => 'Kapan pesanan ready stock vs pre-order diproses?',
                    'a' => 'Pesanan ready stock dibayar lunas (harga produk + ongkir) dan dikirim dalam 1–2 hari kerja setelah verifikasi. Pesanan pre-order dan custom mulai dirajut setelah pembayaran DP diverifikasi.',
                ],
            ],
        ],
        [
            'title' => 'Pengiriman',
            'icon' => 'local_shipping',
            'items' => [
                [
                    'q' => 'Kurir apa saja yang didukung dan bagaimana ongkir dihitung?',
                    'a' => "Kami melayani pengiriman ke seluruh Indonesia lewat JNE, J&T, SiCepat, dan POS. Ongkir dihitung otomatis dari berat produk ditambah berat kemasan {$packagingWeight} gram (atau berat volumetrik untuk produk berdimensi besar seperti tas dan karpet).",
                ],
                [
                    'q' => 'Bagaimana cara melacak status pesanan?',
                    'a' => 'Kamu dapat memantau perkembangan produksi, pembayaran, serta nomor resi pengiriman lewat menu Lacak Pesanan menggunakan kode pesanan dan nomor HP.',
                ],
            ],
        ],
        [
            'title' => 'Perawatan Rajutan',
            'icon' => 'dry_cleaning',
            'items' => [
                [
                    'q' => 'Bagaimana cara mencuci produk rajut agar tidak melar?',
                    'a' => 'Cuci manual secara lembut menggunakan air dingin dan deterjen cair yang lembut. Jangan disikat atau diperas terlalu kuat—cukup tekan perlahan dengan handuk bersih lalu keringkan mendatar di tempat teduh.',
                ],
                [
                    'q' => 'Apakah produk rajutan boleh disetrika?',
                    'a' => 'Tidak disarankan menyetrika langsung permukaan benang karena dapat merusak tekstur tusukan rajut. Cukup rapikan bentuknya dengan tangan saat masih setengah kering.',
                ],
            ],
        ],
    ];
@endphp

@section('content')
    <section class="bg-mist py-10 lg:py-14">
        <div class="container-page">
            <p class="overline-text">Pusat Informasi</p>
            <h1 class="heading h1 mt-2">FAQ &amp; Kebijakan Toko</h1>
            <p class="mt-3 max-w-2xl text-muted">
                Pahami aturan pre-order, pembayaran, pengiriman, dan perawatan rajutan sebelum memesan supaya pengalaman belanjamu makin nyaman.
            </p>

            <x-info-banner icon="info" class="mt-6">
                Ringkasan aturan aktif: DP {{ $dpPercent }}% · Batas bayar DP {{ $dpExpiryHours }} jam · Batas pelunasan {{ $remainingExpiryDays }} hari · Kuota {{ $weeklyQuota }} pesanan/minggu.
            </x-info-banner>
        </div>
    </section>

    <section class="section bg-canvas">
        <div class="container-page space-y-8">
            @foreach ($sections as $sectionIndex => $section)
                <div class="card p-5 sm:p-6 lg:p-8" x-data="{ openItem: {{ $sectionIndex === 0 ? '0' : 'null' }} }">
                    <div class="flex items-center gap-3 pb-4 border-b border-line">
                        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-full bg-mist text-burgundy">
                            <x-icon :name="$section['icon']" :size="20" />
                        </span>
                        <h2 class="heading h3">{{ $section['title'] }}</h2>
                    </div>

                    <div class="divide-y divide-line-soft">
                        @foreach ($section['items'] as $itemIndex => $item)
                            <div>
                                <button type="button"
                                    x-on:click="openItem = openItem === {{ $itemIndex }} ? null : {{ $itemIndex }}"
                                    :aria-expanded="openItem === {{ $itemIndex }}"
                                    class="flex min-h-12 w-full items-center justify-between gap-4 py-4 text-left font-bold text-ink hover:text-burgundy">
                                    <span>{{ $item['q'] }}</span>
                                    <x-icon name="expand_more" :size="20" class="shrink-0 text-burgundy transition-transform duration-200"
                                        x-bind:class="openItem === {{ $itemIndex }} ? 'rotate-180' : ''" />
                                </button>
                                <div x-show="openItem === {{ $itemIndex }}" @if (! ($sectionIndex === 0 && $itemIndex === 0)) x-cloak @endif
                                    class="pb-4 text-sm leading-relaxed text-muted sm:text-base">
                                    {{ $item['a'] }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

            <div class="card flex flex-col items-start justify-between gap-4 bg-mist p-6 sm:flex-row sm:items-center lg:p-8">
                <div>
                    <h2 class="heading h3">Masih ada pertanyaan lain?</h2>
                    <p class="mt-1 text-sm text-muted">Tim admin Loopie Carry siap membantu konsultasi produk atau pesanan custom.</p>
                </div>
                <x-wa-button variant="primary" message="Halo Loopie Carry, saya ingin bertanya tentang aturan pemesanan.">
                    Tanya via WhatsApp
                </x-wa-button>
            </div>
        </div>
    </section>
@endsection
