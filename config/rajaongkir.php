<?php

// Konfigurasi integrasi RajaOngkir (Komerce API v1) — F08 (Shalwa).
return [
    'api_key' => env('RAJAONGKIR_API_KEY'),
    'base_url' => rtrim((string) env('RAJAONGKIR_BASE_URL', 'https://rajaongkir.komerce.id/api/v1'), '/'),
    'couriers' => env('RAJAONGKIR_COURIERS', 'jne:jnt:sicepat:pos'),
    'timeout' => (int) env('RAJAONGKIR_TIMEOUT', 10),
    'cache_ttl' => (int) env('RAJAONGKIR_CACHE_TTL', 21600), // 6 jam
    'fake' => filter_var(env('RAJAONGKIR_FAKE', false), FILTER_VALIDATE_BOOL),
    'fallback_message' => 'Ongkir dikonfirmasi admin',
];
