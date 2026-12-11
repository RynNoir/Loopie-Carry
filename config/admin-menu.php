<?php

/*
 * Semua menu sidebar admin. Menu tampil otomatis begitu route-nya ada,
 * jadi cukup pakai nama route di bawah ini pada fitur masing-masing.
 * "icon" diawali "loopie:" = ikon kustom di resources/svg/icons/.
 */
return [
    ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'admin.dashboard'],
    ['label' => 'Produk', 'icon' => 'inventory_2', 'route' => 'admin.products.index'],
    ['label' => 'Kategori', 'icon' => 'category', 'route' => 'admin.categories.index'],
    ['label' => 'Request Custom', 'icon' => 'loopie:pesan-custom', 'route' => 'admin.custom-requests.index'],
    ['label' => 'Pesanan', 'icon' => 'receipt_long', 'route' => 'admin.orders.index'],
    ['label' => 'Pembayaran', 'icon' => 'payments', 'route' => 'admin.payments.index'],
    ['label' => 'Pengiriman & Resi', 'icon' => 'local_shipping', 'route' => 'admin.shipments.index'],
    ['label' => 'Galeri', 'icon' => 'photo_library', 'route' => 'admin.gallery.index'],
    ['label' => 'Ulasan', 'icon' => 'reviews', 'route' => 'admin.reviews.index'],
    ['label' => 'Laporan', 'icon' => 'bar_chart', 'route' => 'admin.reports.index'],
    ['label' => 'Log AI', 'icon' => 'auto_awesome', 'route' => 'admin.ai-logs.index'],
    ['label' => 'Pengaturan', 'icon' => 'settings', 'route' => 'admin.settings.index'],
];
