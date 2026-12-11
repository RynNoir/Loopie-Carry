<?php

return [
    // Akun admin awal, dibuat oleh AdminSeeder.
    'admin' => [
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    // Slug kategori yang produknya wajib punya dimensi (ongkir volumetrik).
    'dimension_required_categories' => ['tas', 'karpet-bunga'],
];
