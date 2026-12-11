<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Integrasi ongkir RajaOngkir Komerce API v1 (F08).
 */
class ShippingService
{
    public const FALLBACK_MESSAGE = 'Ongkir dikonfirmasi admin';

    /**
     * Mode stub/fake hanya aktif jika diizinkan di config dan BUKAN di environment production.
     */
    public function isFakeMode(): bool
    {
        return (bool) config('rajaongkir.fake', false) && ! app()->isProduction();
    }

    /**
     * ID lokasi asal toko dari tabel settings (diisi admin pada Pengaturan / F14).
     */
    public function originDestinationId(): ?string
    {
        $origin = setting('origin_destination_id');

        if ($origin === null) {
            return null;
        }

        $trimmed = trim((string) $origin);

        return $trimmed !== '' ? $trimmed : null;
    }

    /**
     * Hitung berat paket yang ditagihkan (gram):
     * max(Σ(berat_produk × qty) + kemasan, total_berat_volumetrik).
     * Rumus volumetrik standar kargo (cm): (P × L × T) / 6000 kg → × 1000 gram.
     *
     * @param  iterable<int, array<string, mixed>>  $items
     */
    public function calculateWeight(iterable $items): int
    {
        $actualProductWeight = 0;
        $totalVolumeCm3 = 0.0;
        $totalQty = 0;

        foreach ($items as $item) {
            $qty = max(0, (int) ($item['qty'] ?? 0));
            if ($qty === 0) {
                continue;
            }

            $totalQty += $qty;
            [$weightGram, $lengthCm, $widthCm, $heightCm] = $this->extractDimensions($item);

            $actualProductWeight += max(0, $weightGram) * $qty;

            if ($lengthCm > 0 && $widthCm > 0 && $heightCm > 0) {
                $totalVolumeCm3 += ($lengthCm * $widthCm * $heightCm) * $qty;
            }
        }

        if ($totalQty === 0) {
            return 0;
        }

        $packagingWeight = max(0, (int) setting('packaging_weight_gram', 150));
        $actualWithPackaging = $actualProductWeight + $packagingWeight;
        $volumetricGram = $totalVolumeCm3 > 0
            ? (int) ceil(($totalVolumeCm3 / 6000) * 1000)
            : 0;

        return max(1, $actualWithPackaging, $volumetricGram);
    }

    /**
     * Cari tujuan domestik (kecamatan/kota/kode pos) untuk autocomplete.
     * Endpoint resmi: GET /destination/domestic-destination?search=...&limit=...&offset=...
     *
     * @return list<array{id: string, label: string, subdistrict_name: string, district_name: string, city_name: string, province_name: string, zip_code: string}>
     */
    public function searchDestination(string $query, int $limit = 10, int $offset = 0): array
    {
        $normalizedQuery = trim($query);
        if (mb_strlen($normalizedQuery) < 2) {
            return [];
        }

        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);

        if ($this->isFakeMode()) {
            return $this->fakeDestinations($normalizedQuery, $limit);
        }

        $apiKey = trim((string) config('rajaongkir.api_key'));
        if ($apiKey === '') {
            return [];
        }

        $cacheKey = sprintf(
            'rajaongkir:dest:%d:%d:%s',
            $limit,
            $offset,
            sha1(mb_strtolower($normalizedQuery))
        );

        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $response = $this->client($apiKey)->get('/destination/domestic-destination', [
                'search' => $normalizedQuery,
                'limit' => $limit,
                'offset' => $offset,
            ]);

            if (! $response->successful()) {
                Log::warning('RajaOngkir destination search failed', [
                    'status' => $response->status(),
                ]);

                return [];
            }

            $payload = $response->json();
            if (! is_array($payload) || ! $this->isSuccessfulMeta($payload)) {
                return [];
            }

            $destinations = $this->normalizeDestinations($payload['data'] ?? []);
            Cache::put($cacheKey, $destinations, $this->cacheTtl());

            return $destinations;
        } catch (Throwable $e) {
            Log::warning('RajaOngkir destination search exception', [
                'error' => $e->getMessage(),
            ]);

            return [];
        }
    }

    /**
     * Hitung ongkos kirim domestik dari lokasi asal toko ke tujuan.
     * Endpoint resmi: POST /calculate/domestic-cost (form-urlencoded).
     *
     * @param  array<int, string>|string|null  $couriers
     * @return array{fallback: bool, message: ?string, services: list<array{courier: string, courier_name: string, service: string, description: string, cost: int, etd: string}>}
     */
    public function cost(
        int|string $destinationId,
        int $weightGram,
        array|string|null $couriers = null,
        int|string|null $originId = null,
    ): array {
        $destination = trim((string) $destinationId);
        $weight = max(1, $weightGram);
        $courierList = $this->normalizeCouriers($couriers);
        $courierParam = implode(':', $courierList);

        if ($destination === '' || $courierParam === '') {
            return $this->fallbackResponse();
        }

        if ($this->isFakeMode()) {
            return $this->fakeCost($weight, $courierList);
        }

        $origin = trim((string) ($originId ?? $this->originDestinationId() ?? ''));
        $apiKey = trim((string) config('rajaongkir.api_key'));

        if ($origin === '' || $apiKey === '') {
            return $this->fallbackResponse();
        }

        $sortedCouriers = $courierList;
        sort($sortedCouriers);

        $cacheKey = sprintf(
            'rajaongkir:cost:%s:%s:%d:%s',
            $origin,
            $destination,
            $weight,
            implode(':', $sortedCouriers)
        );

        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $response = $this->client($apiKey)->asForm()->post('/calculate/domestic-cost', [
                'origin' => $origin,
                'destination' => $destination,
                'weight' => $weight,
                'courier' => $courierParam,
                'price' => 'lowest',
            ]);

            if (! $response->successful()) {
                Log::warning('RajaOngkir cost calculation failed', [
                    'status' => $response->status(),
                ]);

                return $this->fallbackResponse();
            }

            $payload = $response->json();
            if (! is_array($payload) || ! $this->isSuccessfulMeta($payload)) {
                return $this->fallbackResponse();
            }

            $services = $this->normalizeCostItems($payload['data'] ?? []);
            if ($services === []) {
                return $this->fallbackResponse();
            }

            $result = [
                'fallback' => false,
                'message' => null,
                'services' => $services,
            ];

            // Hanya cache respons sukses yang memiliki daftar layanan valid.
            Cache::put($cacheKey, $result, $this->cacheTtl());

            return $result;
        } catch (Throwable $e) {
            Log::warning('RajaOngkir cost calculation exception', [
                'error' => $e->getMessage(),
            ]);

            return $this->fallbackResponse();
        }
    }

    private function client(string $apiKey): PendingRequest
    {
        return Http::baseUrl((string) config('rajaongkir.base_url'))
            ->timeout(max(1, (int) config('rajaongkir.timeout', 10)))
            ->acceptJson()
            ->withHeaders(['key' => $apiKey]);
    }

    private function cacheTtl(): int
    {
        return max(60, (int) config('rajaongkir.cache_ttl', 21600));
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array{0: int, 1: float, 2: float, 3: float}
     */
    private function extractDimensions(array $item): array
    {
        if (isset($item['product']) && $item['product'] instanceof Product) {
            $product = $item['product'];

            return [
                (int) $product->weight_gram,
                (float) ($product->length_cm ?? 0),
                (float) ($product->width_cm ?? 0),
                (float) ($product->height_cm ?? 0),
            ];
        }

        return [
            (int) ($item['weight_gram'] ?? 0),
            (float) ($item['length_cm'] ?? 0),
            (float) ($item['width_cm'] ?? 0),
            (float) ($item['height_cm'] ?? 0),
        ];
    }

    /**
     * @param  array<int, string>|string|null  $couriers
     * @return list<string>
     */
    private function normalizeCouriers(array|string|null $couriers): array
    {
        $raw = $couriers ?? config('rajaongkir.couriers', 'jne:jnt:sicepat:pos');
        $parts = is_array($raw) ? $raw : explode(':', (string) $raw);

        $normalized = [];
        foreach ($parts as $part) {
            $code = strtolower(trim((string) $part));
            if ($code !== '' && ! in_array($code, $normalized, true)) {
                $normalized[] = $code;
            }
        }

        return $normalized;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function isSuccessfulMeta(array $payload): bool
    {
        $meta = $payload['meta'] ?? null;
        if (! is_array($meta)) {
            return isset($payload['data']) && is_array($payload['data']);
        }

        $code = $meta['code'] ?? 200;
        $status = $meta['status'] ?? 'success';

        if ((int) $code >= 400) {
            return false;
        }

        return $status === true || strtolower((string) $status) === 'success';
    }

    /**
     * @return list<array{id: string, label: string, subdistrict_name: string, district_name: string, city_name: string, province_name: string, zip_code: string}>
     */
    private function normalizeDestinations(mixed $data): array
    {
        if (! is_array($data)) {
            return [];
        }

        $results = [];
        foreach ($data as $row) {
            if (! is_array($row) || ! isset($row['id'])) {
                continue;
            }

            $subdistrict = (string) ($row['subdistrict_name'] ?? $row['subdistrict'] ?? '');
            $district = (string) ($row['district_name'] ?? $row['district'] ?? '');
            $city = (string) ($row['city_name'] ?? $row['city'] ?? '');
            $province = (string) ($row['province_name'] ?? $row['province'] ?? '');
            $zip = (string) ($row['zip_code'] ?? $row['postal_code'] ?? '');
            $label = (string) ($row['label'] ?? $row['text'] ?? implode(', ', array_filter([
                $subdistrict,
                $district,
                $city,
                $province,
                $zip,
            ])));

            $results[] = [
                'id' => (string) $row['id'],
                'label' => $label,
                'subdistrict_name' => $subdistrict,
                'district_name' => $district,
                'city_name' => $city,
                'province_name' => $province,
                'zip_code' => $zip,
            ];
        }

        return $results;
    }

    /**
     * Mendukung respons data datar (Komerce v1/v2) maupun bertingkat (`costs[]`).
     *
     * @return list<array{courier: string, courier_name: string, service: string, description: string, cost: int, etd: string}>
     */
    private function normalizeCostItems(mixed $data): array
    {
        if (! is_array($data)) {
            return [];
        }

        $services = [];
        foreach ($data as $row) {
            if (! is_array($row)) {
                continue;
            }

            $courierCode = strtolower((string) ($row['code'] ?? ''));
            $courierName = (string) ($row['name'] ?? strtoupper($courierCode));

            if (isset($row['costs']) && is_array($row['costs'])) {
                foreach ($row['costs'] as $nested) {
                    if (! is_array($nested) || ! isset($nested['cost'])) {
                        continue;
                    }

                    $services[] = $this->formatServiceItem($courierCode, $courierName, $nested);
                }

                continue;
            }

            if (isset($row['cost'], $row['service'])) {
                $services[] = $this->formatServiceItem($courierCode, $courierName, $row);
            }
        }

        usort($services, fn (array $a, array $b) => $a['cost'] <=> $b['cost']);

        return $services;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array{courier: string, courier_name: string, service: string, description: string, cost: int, etd: string}
     */
    private function formatServiceItem(string $courierCode, string $courierName, array $item): array
    {
        return [
            'courier' => $courierCode,
            'courier_name' => $courierName,
            'service' => (string) ($item['service'] ?? ''),
            'description' => (string) ($item['description'] ?? ''),
            'cost' => (int) $item['cost'],
            'etd' => (string) ($item['etd'] ?? ''),
        ];
    }

    /**
     * @return array{fallback: bool, message: string, services: list<never>}
     */
    private function fallbackResponse(): array
    {
        return [
            'fallback' => true,
            'message' => (string) config('rajaongkir.fallback_message', self::FALLBACK_MESSAGE),
            'services' => [],
        ];
    }

    /**
     * @return list<array{id: string, label: string, subdistrict_name: string, district_name: string, city_name: string, province_name: string, zip_code: string}>
     */
    private function fakeDestinations(string $query, int $limit): array
    {
        $samples = [
            [
                'id' => '31711',
                'label' => 'GAMBIR, GAMBIR, JAKARTA PUSAT, DKI JAKARTA, 10110',
                'subdistrict_name' => 'Gambir',
                'district_name' => 'Gambir',
                'city_name' => 'Jakarta Pusat',
                'province_name' => 'DKI Jakarta',
                'zip_code' => '10110',
            ],
            [
                'id' => '55281',
                'label' => 'CATURTUNGGAL, DEPOK, SLEMAN, DI YOGYAKARTA, 55281',
                'subdistrict_name' => 'Caturtunggal',
                'district_name' => 'Depok',
                'city_name' => 'Sleman',
                'province_name' => 'DI Yogyakarta',
                'zip_code' => '55281',
            ],
            [
                'id' => '40132',
                'label' => 'LEBAK GEDE, COBLONG, BANDUNG, JAWA BARAT, 40132',
                'subdistrict_name' => 'Lebak Gede',
                'district_name' => 'Coblong',
                'city_name' => 'Bandung',
                'province_name' => 'Jawa Barat',
                'zip_code' => '40132',
            ],
            [
                'id' => '60286',
                'label' => 'AIRLANGGA, GUBENG, SURABAYA, JAWA TIMUR, 60286',
                'subdistrict_name' => 'Airlangga',
                'district_name' => 'Gubeng',
                'city_name' => 'Surabaya',
                'province_name' => 'Jawa Timur',
                'zip_code' => '60286',
            ],
        ];

        $needle = mb_strtolower($query);
        $matched = array_values(array_filter(
            $samples,
            fn (array $item) => str_contains(mb_strtolower($item['label']), $needle)
        ));

        return array_slice($matched !== [] ? $matched : $samples, 0, $limit);
    }

    /**
     * @param  list<string>  $couriers
     * @return array{fallback: bool, message: ?string, services: list<array{courier: string, courier_name: string, service: string, description: string, cost: int, etd: string}>}
     */
    private function fakeCost(int $weightGram, array $couriers): array
    {
        $kg = max(1, (int) ceil($weightGram / 1000));

        $catalog = [
            'sicepat' => [
                ['courier' => 'sicepat', 'courier_name' => 'SiCepat Express', 'service' => 'REG', 'description' => 'Layanan Reguler', 'cost' => 16000 * $kg, 'etd' => '2-3 hari'],
            ],
            'jnt' => [
                ['courier' => 'jnt', 'courier_name' => 'J&T Express', 'service' => 'EZ', 'description' => 'Reguler', 'cost' => 17000 * $kg, 'etd' => '2-3 hari'],
            ],
            'jne' => [
                ['courier' => 'jne', 'courier_name' => 'JNE', 'service' => 'REG', 'description' => 'Layanan Reguler', 'cost' => 18000 * $kg, 'etd' => '2-3 hari'],
                ['courier' => 'jne', 'courier_name' => 'JNE', 'service' => 'YES', 'description' => 'Yakin Esok Sampai', 'cost' => 30000 * $kg, 'etd' => '1-1 hari'],
            ],
            'pos' => [
                ['courier' => 'pos', 'courier_name' => 'POS Indonesia', 'service' => 'Pos Reguler', 'description' => 'Pos Reguler', 'cost' => 15000 * $kg, 'etd' => '3-5 hari'],
            ],
        ];

        $services = [];
        foreach ($couriers as $courier) {
            foreach ($catalog[$courier] ?? [] as $service) {
                $services[] = $service;
            }
        }

        usort($services, fn (array $a, array $b) => $a['cost'] <=> $b['cost']);

        return [
            'fallback' => false,
            'message' => null,
            'services' => $services,
        ];
    }
}
