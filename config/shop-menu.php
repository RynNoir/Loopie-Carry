<?php

/*
 * Menu toko. Tautan aktif otomatis begitu route-nya ada; sebelum itu mengarah ke "#".
 */
return [
    'header' => [
        ['label' => 'Beranda', 'route' => 'home'],
        ['label' => 'Katalog', 'route' => 'catalog'],
        ['label' => 'Pesan Custom', 'route' => 'custom'],
        ['label' => 'Tentang Kami', 'route' => 'about'],
    ],
    'bottom' => [
        ['label' => 'Beranda', 'icon' => 'home', 'route' => 'home'],
        ['label' => 'Katalog', 'icon' => 'storefront', 'route' => 'catalog'],
        ['label' => 'Custom', 'icon' => 'loopie:pesan-custom', 'route' => 'custom'],
        ['label' => 'Pesanan', 'icon' => 'receipt_long', 'route' => 'tracking'],
        ['label' => 'Akun', 'icon' => 'person', 'route' => 'account'],
    ],
    'footer' => [
        ['label' => 'Katalog', 'route' => 'catalog'],
        ['label' => 'Pesan Custom', 'route' => 'custom'],
        ['label' => 'Galeri', 'route' => 'gallery'],
        ['label' => 'FAQ & Kebijakan', 'route' => 'faq'],
        ['label' => 'Lacak Pesanan', 'route' => 'tracking'],
        ['label' => 'Tentang Kami', 'route' => 'about'],
    ],
];
