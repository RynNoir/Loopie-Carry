<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Setting;
use App\Services\ShippingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ShippingServiceTest extends TestCase
{
    use RefreshDatabase;

    private ShippingService $shipping;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        if (empty(config('app.key'))) {
            config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
        }

        config([
            'rajaongkir.api_key' => 'test-api-key',
            'rajaongkir.base_url' => 'https://rajaongkir.komerce.id/api/v1',
            'rajaongkir.couriers' => 'jne:jnt:sicepat:pos',
            'rajaongkir.timeout' => 10,
            'rajaongkir.cache_ttl' => 21600,
            'rajaongkir.fake' => false,
        ]);

        Setting::set('origin_destination_id', '55281');
        Setting::set('packaging_weight_gram', 150);

        $this->shipping = app(ShippingService::class);
    }

    public function test_config_fake_default_false_dan_nonaktif_di_production(): void
    {
        $rawConfig = require base_path('config/rajaongkir.php');
        $this->assertFalse($rawConfig['fake']);

        config(['rajaongkir.fake' => false]);
        $this->assertFalse($this->shipping->isFakeMode());

        config(['rajaongkir.fake' => true]);
        $this->assertTrue($this->shipping->isFakeMode());

        $this->app->detectEnvironment(fn () => 'production');
        $this->assertFalse($this->shipping->isFakeMode());
    }

    public function test_berat_mengambil_yang_lebih_besar_antara_aktual_plus_kemasan_dan_volumetrik(): void
    {
        $ganci = Product::factory()->create([
            'weight_gram' => 50,
            'length_cm' => 10,
            'width_cm' => 10,
            'height_cm' => 5,
        ]);

        // Aktual: (50 * 2) + 150 kemasan = 250g. Volumetrik: (10*10*5*2)/6000*1000 = 167g -> ambil 250g.
        $this->assertSame(250, $this->shipping->calculateWeight([
            ['product' => $ganci, 'qty' => 2],
        ]));

        $karpet = Product::factory()->create([
            'weight_gram' => 400,
            'length_cm' => 40,
            'width_cm' => 40,
            'height_cm' => 15,
        ]);

        // Aktual: (400 * 1) + 150 = 550g. Volumetrik: (40*40*15)/6000*1000 = 4000g -> ambil 4000g.
        $this->assertSame(4000, $this->shipping->calculateWeight([
            ['product' => $karpet, 'qty' => 1],
        ]));

        // Multi-item: total aktual = (50*2 + 400*1) + 150 = 650g; total volumetrik = (500*2 + 24000*1)/6000*1000 = 4167g.
        $this->assertSame(4167, $this->shipping->calculateWeight([
            ['product' => $ganci, 'qty' => 2],
            ['product' => $karpet, 'qty' => 1],
        ]));
    }

    public function test_cari_tujuan_memanggil_api_komerce_dan_di_cache(): void
    {
        Http::fake([
            'https://rajaongkir.komerce.id/api/v1/destination/domestic-destination*' => Http::response([
                'meta' => ['code' => 200, 'status' => 'success'],
                'data' => [
                    [
                        'id' => 31711,
                        'label' => 'GAMBIR, GAMBIR, JAKARTA PUSAT, DKI JAKARTA, 10110',
                        'subdistrict_name' => 'Gambir',
                        'district_name' => 'Gambir',
                        'city_name' => 'Jakarta Pusat',
                        'province_name' => 'DKI Jakarta',
                        'zip_code' => '10110',
                    ],
                ],
            ]),
        ]);

        $first = $this->shipping->searchDestination('gambir');
        $second = $this->shipping->searchDestination('  GAMBIR  ');

        $this->assertCount(1, $first);
        $this->assertSame('31711', $first[0]['id']);
        $this->assertSame($first, $second);

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->hasHeader('key', 'test-api-key')
            && str_contains($request->url(), '/destination/domestic-destination')
            && $request['search'] === 'gambir');
    }

    public function test_hitung_ongkir_menampilkan_banyak_kurir_dan_cache_memuat_asal_tujuan_berat_kurir(): void
    {
        Http::fake([
            'https://rajaongkir.komerce.id/api/v1/calculate/domestic-cost' => Http::response([
                'meta' => ['code' => 200, 'status' => 'success'],
                'data' => [
                    [
                        'code' => 'jne',
                        'name' => 'JNE',
                        'service' => 'REG',
                        'description' => 'Layanan Reguler',
                        'cost' => 18000,
                        'etd' => '2-3',
                    ],
                    [
                        'code' => 'sicepat',
                        'name' => 'SiCepat',
                        'service' => 'REG',
                        'description' => 'Regular Service',
                        'cost' => 16000,
                        'etd' => '2-3',
                    ],
                ],
            ]),
        ]);

        $result = $this->shipping->cost('31711', 500, 'jne:sicepat');

        $this->assertFalse($result['fallback']);
        $this->assertNull($result['message']);
        $this->assertCount(2, $result['services']);
        $this->assertSame('sicepat', $result['services'][0]['courier']);
        $this->assertSame(16000, $result['services'][0]['cost']);

        // Urutan kurir berbeda tetap memakai cache key yang sama.
        $cached = $this->shipping->cost('31711', 500, ['sicepat', 'jne']);
        $this->assertSame($result, $cached);
        Http::assertSentCount(1);

        // Berat berbeda harus membuat cache key berbeda dan memanggil API lagi.
        $this->shipping->cost('31711', 1000, 'jne:sicepat');
        Http::assertSentCount(2);

        // Asal berbeda harus membuat cache key berbeda.
        Setting::set('origin_destination_id', '40132');
        $this->shipping->cost('31711', 500, 'jne:sicepat');
        Http::assertSentCount(3);

        Http::assertSent(fn ($request) => $request->hasHeader('key', 'test-api-key')
            && $request['destination'] === '31711'
            && $request['price'] === 'lowest');
    }

    public function test_fallback_muncul_tanpa_error_saat_api_gagal_dan_tidak_di_cache(): void
    {
        $attempt = 0;

        Http::fake(function () use (&$attempt) {
            $attempt++;

            if ($attempt === 1) {
                return Http::response(['meta' => ['code' => 500, 'status' => 'error']], 500);
            }

            if ($attempt === 2) {
                throw new ConnectionException('Connection timed out');
            }

            return Http::response([
                'meta' => ['code' => 200, 'status' => 'success'],
                'data' => [
                    [
                        'code' => 'jnt',
                        'name' => 'J&T Express',
                        'service' => 'EZ',
                        'description' => 'Reguler',
                        'cost' => 17000,
                        'etd' => '2-3',
                    ],
                ],
            ], 200);
        });

        $failed = $this->shipping->cost('31711', 500, 'jnt');
        $this->assertTrue($failed['fallback']);
        $this->assertSame(ShippingService::FALLBACK_MESSAGE, $failed['message']);
        $this->assertSame([], $failed['services']);

        $timedOut = $this->shipping->cost('31711', 500, 'jnt');
        $this->assertTrue($timedOut['fallback']);

        // Karena respons gagal tidak di-cache, panggilan ke-3 berhasil memanggil API lagi.
        $recovered = $this->shipping->cost('31711', 500, 'jnt');
        $this->assertFalse($recovered['fallback']);
        $this->assertCount(1, $recovered['services']);
        $this->assertSame(3, $attempt);
        Http::assertSentCount(2);
    }

    public function test_mendukung_format_respons_bertingkat_costs(): void
    {
        Http::fake([
            'https://rajaongkir.komerce.id/api/v1/calculate/domestic-cost' => Http::response([
                'meta' => ['code' => 200, 'status' => 'success'],
                'data' => [
                    [
                        'code' => 'jne',
                        'name' => 'JNE',
                        'costs' => [
                            ['service' => 'YES', 'description' => 'Yakin Esok Sampai', 'cost' => 35000, 'etd' => '1-1'],
                            ['service' => 'REG', 'description' => 'Reguler', 'cost' => 18000, 'etd' => '2-3'],
                        ],
                    ],
                ],
            ]),
        ]);

        $result = $this->shipping->cost('31711', 500, 'jne');

        $this->assertFalse($result['fallback']);
        $this->assertCount(2, $result['services']);
        $this->assertSame('REG', $result['services'][0]['service']);
        $this->assertSame(18000, $result['services'][0]['cost']);
        $this->assertSame('YES', $result['services'][1]['service']);
    }

    public function test_fallback_muncul_bila_origin_belum_diatur_tanpa_memanggil_api(): void
    {
        Http::fake();
        Setting::set('origin_destination_id', null);

        $result = $this->shipping->cost('31711', 500, 'jne');

        $this->assertTrue($result['fallback']);
        $this->assertSame(ShippingService::FALLBACK_MESSAGE, $result['message']);
        $this->assertSame([], $result['services']);
        Http::assertNothingSent();
    }

    public function test_endpoint_tujuan_dan_cek_ongkir_berjalan_dan_terkena_rate_limit(): void
    {
        Http::fake([
            'https://rajaongkir.komerce.id/api/v1/destination/domestic-destination*' => Http::response([
                'meta' => ['code' => 200, 'status' => 'success'],
                'data' => [
                    ['id' => 31711, 'label' => 'Gambir, Jakarta Pusat', 'zip_code' => '10110'],
                ],
            ]),
            'https://rajaongkir.komerce.id/api/v1/calculate/domestic-cost' => Http::response([
                'meta' => ['code' => 200, 'status' => 'success'],
                'data' => [
                    ['code' => 'jne', 'name' => 'JNE', 'service' => 'REG', 'description' => 'Reguler', 'cost' => 18000, 'etd' => '2-3'],
                    ['code' => 'jnt', 'name' => 'J&T', 'service' => 'EZ', 'description' => 'Reguler', 'cost' => 17000, 'etd' => '2-3'],
                ],
            ]),
        ]);

        $destResponse = $this->getJson(route('shipping.destinations', ['q' => 'gambir']));
        $destResponse->assertOk()->assertJsonPath('data.0.id', '31711');

        $product = Product::factory()->create([
            'weight_gram' => 250,
            'length_cm' => 10,
            'width_cm' => 10,
            'height_cm' => 5,
        ]);

        $costResponse = $this->postJson(route('shipping.cost'), [
            'destination_id' => '31711',
            'items' => [
                ['product_id' => $product->id, 'qty' => 2],
            ],
        ]);

        $costResponse->assertOk()
            ->assertJsonPath('weight_gram', 650)
            ->assertJsonPath('fallback', false)
            ->assertJsonCount(2, 'services');

        // Cek throttle di endpoint POST /ongkir/cek (batas 20/menit).
        for ($i = 0; $i < 19; $i++) {
            $this->postJson(route('shipping.cost'), [
                'destination_id' => '31711',
                'weight_gram' => 500,
            ])->assertOk();
        }

        $this->postJson(route('shipping.cost'), [
            'destination_id' => '31711',
            'weight_gram' => 500,
        ])->assertStatus(429);

        // Cek throttle di endpoint GET /ongkir/tujuan (batas 30/menit; 1 sudah dipanggil di atas).
        for ($i = 0; $i < 29; $i++) {
            $this->getJson(route('shipping.destinations', ['q' => 'gambir']))->assertOk();
        }

        $this->getJson(route('shipping.destinations', ['q' => 'gambir']))->assertStatus(429);
    }

    public function test_respons_gagal_pencarian_tujuan_tidak_di_cache(): void
    {
        $attempt = 0;

        Http::fake(function () use (&$attempt) {
            $attempt++;

            if ($attempt === 1) {
                return Http::response(['meta' => ['code' => 500, 'status' => 'error']], 500);
            }

            return Http::response([
                'meta' => ['code' => 200, 'status' => 'success'],
                'data' => [
                    ['id' => 55281, 'label' => 'Depok, Sleman', 'zip_code' => '55281'],
                ],
            ]);
        });

        $this->assertSame([], $this->shipping->searchDestination('depok'));
        $recovered = $this->shipping->searchDestination('depok');

        $this->assertCount(1, $recovered);
        $this->assertSame('55281', $recovered[0]['id']);
        Http::assertSentCount(2);
    }

    public function test_mode_fake_mengembalikan_data_stub_tanpa_http(): void
    {
        Http::fake();
        config(['rajaongkir.fake' => true]);

        $destinations = $this->shipping->searchDestination('depok');
        $cost = $this->shipping->cost('31711', 1200);

        $this->assertNotEmpty($destinations);
        $this->assertFalse($cost['fallback']);
        $this->assertGreaterThanOrEqual(2, count($cost['services']));
        Http::assertNothingSent();
    }
}
