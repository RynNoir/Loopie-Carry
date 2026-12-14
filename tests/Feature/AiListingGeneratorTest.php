<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Jobs\GenerateProductListing;
use App\Livewire\Admin\ProductsForm;
use App\Livewire\Ai\ListingGenerator;
use App\Models\AiLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\AI\AiClient;
use App\Services\AI\AiException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AiListingGeneratorTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');

        config([
            'ai.provider' => 'gemini',
            'ai.api_key' => 'test-secret-gemini-key',
            'ai.model' => 'gemini-2.5-flash',
            'ai.timeout' => 30,
        ]);

        $this->category = Category::factory()->create([
            'name' => 'Sarung Tumbler',
            'slug' => 'sarung-tumbler',
        ]);
        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);
    }

    public function test_halaman_tambah_dan_edit_produk_menampilkan_panel_ai(): void
    {
        $product = Product::factory()->create([
            'category_id' => $this->category->id,
            'type' => ProductType::Preorder,
        ]);

        $this->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('Buat dengan AI')
            ->assertSee('Generate Deskripsi')
            ->assertSee('Periksa dan edit hasil AI sebelum disimpan.');

        $this->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('Buat dengan AI')
            ->assertSee('Generate Deskripsi');
    }

    public function test_non_admin_ditolak_memanggil_listing_generator(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ListingGenerator::class)
            ->call('generate', (string) $this->category->id, 'preorder', [])
            ->assertForbidden();
    }

    public function test_ai_client_mengirim_request_gemini_dan_mencatat_ai_logs_tanpa_api_key(): void
    {
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => '{"judul":"Sarung Tumbler Rajut Pastel","deskripsi":"Paragraf satu.\n\nParagraf dua.","perawatan":["Cuci lembut dengan air dingin","Keringkan di tempat teduh"],"caption_medsos":"Biar tumbler makin gemas! #LoopieCarry"}',
                        ]],
                    ],
                ]],
                'usageMetadata' => [
                    'promptTokenCount' => 320,
                    'candidatesTokenCount' => 110,
                ],
            ]),
        ]);

        $result = app(AiClient::class)->generate(
            feature: 'listing_generator',
            systemPrompt: 'Sistem prompt',
            userPrompt: 'User prompt',
            images: [[
                'mime_type' => 'image/jpeg',
                'data' => base64_encode('fake-image-bytes'),
            ]],
            inputSummary: 'Tes listing sarung tumbler',
            expectJson: true,
        );

        $this->assertSame('gemini', $result['provider']);
        $this->assertSame('gemini-2.5-flash', $result['model']);
        $this->assertSame(320, $result['tokens_in']);
        $this->assertSame(110, $result['tokens_out']);

        Http::assertSent(function (Request $request): bool {
            return str_contains($request->url(), 'models/gemini-2.5-flash:generateContent')
                && ! str_contains($request->url(), 'test-secret-gemini-key')
                && $request->hasHeader('x-goog-api-key', 'test-secret-gemini-key')
                && data_get($request->data(), 'contents.0.parts.1.inlineData.mimeType') === 'image/jpeg';
        });

        $log = AiLog::sole();
        $this->assertSame('listing_generator', $log->feature);
        $this->assertSame('gemini', $log->provider);
        $this->assertSame('gemini-2.5-flash', $log->model);
        $this->assertSame(320, $log->tokens_in);
        $this->assertSame(110, $log->tokens_out);
        $this->assertStringNotContainsString('test-secret-gemini-key', (string) $log->input_summary);
        $this->assertStringNotContainsString('test-secret-gemini-key', (string) $log->output);
    }

    public function test_ai_client_gagal_bila_konfigurasi_atau_respons_error(): void
    {
        config(['ai.api_key' => '']);

        $this->expectException(AiException::class);
        $this->expectExceptionMessage('AI_API_KEY');

        app(AiClient::class)->generate('listing_generator', 'sys', 'usr');
    }

    public function test_job_menggunakan_prompt_sistem_yang_benar_dan_menggabung_perawatan_per_baris(): void
    {
        Storage::disk('public')->put('products/1.jpg', $this->fakeImageBytes());
        Storage::disk('public')->put('products/2.jpg', $this->fakeImageBytes());
        Storage::disk('public')->put('products/3.jpg', $this->fakeImageBytes());
        Storage::disk('public')->put('products/4.jpg', $this->fakeImageBytes());

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => "```json\n{\"judul\":\"Sarung Tumbler Rajut Jinjing\",\"deskripsi\":\"Paragraf satu.\\n\\nParagraf dua.\",\"perawatan\":[\"Cuci manual air dingin\",\"Jangan diperas terlalu keras\",\"Jemur di tempat teduh\"],\"caption_medsos\":\"Teman ngampus estetik! #rajut #loopiecarry\"}\n```",
                        ]],
                    ],
                ]],
                'usageMetadata' => ['promptTokenCount' => 410, 'candidatesTokenCount' => 145],
            ]),
        ]);

        $generationId = 'gen-test-01';
        Storage::disk('local')->put("ai-tmp/{$generationId}/0.jpg", 'temp');

        $job = new GenerateProductListing(
            generationId: $generationId,
            photoSources: [
                ['disk' => 'public', 'path' => 'products/1.jpg', 'mime' => 'image/jpeg'],
                ['disk' => 'public', 'path' => 'products/2.jpg', 'mime' => 'image/jpeg'],
                ['disk' => 'public', 'path' => 'products/3.jpg', 'mime' => 'image/jpeg'],
                ['disk' => 'public', 'path' => 'products/4.jpg', 'mime' => 'image/jpeg'],
            ],
            categoryName: 'Sarung Tumbler',
            typeLabel: 'Pre-order',
            optionsSummary: 'Warna: Pink, Cream; Ukuran: 500ml, 750ml',
        );

        app()->call([$job, 'handle']);

        Http::assertSent(function (Request $request): bool {
            $systemText = (string) data_get($request->data(), 'systemInstruction.parts.0.text');
            $parts = data_get($request->data(), 'contents.0.parts', []);

            return str_contains($systemText, 'Kategori: Sarung Tumbler')
                && str_contains($systemText, 'Tipe: Pre-order')
                && str_contains($systemText, 'Opsi: Warna: Pink, Cream; Ukuran: 500ml, 750ml')
                && str_contains($systemText, 'Judul maksimal 8 kata, tanpa nama toko.')
                && str_contains($systemText, 'Jangan mengklaim kenyamanan, kekuatan, atau kelenturan produk.')
                // 1 teks prompt + maksimal 3 foto produk
                && count($parts) === 4;
        });

        $cached = Cache::get(GenerateProductListing::cacheKey($generationId));
        $this->assertSame('completed', $cached['status']);
        $this->assertSame('Sarung Tumbler Rajut Jinjing', $cached['data']['name']);
        $this->assertSame("Paragraf satu.\n\nParagraf dua.", $cached['data']['description']);
        $this->assertSame("Cuci manual air dingin\nJangan diperas terlalu keras\nJemur di tempat teduh", $cached['data']['care_info']);
        $this->assertSame('Teman ngampus estetik! #rajut #loopiecarry', $cached['data']['caption_medsos']);
        $this->assertFalse(Storage::disk('local')->exists("ai-tmp/{$generationId}/0.jpg"));
    }

    public function test_job_mencoba_ulang_satu_kali_saat_json_rusak_lalu_berhasil(): void
    {
        Storage::disk('public')->put('products/1.jpg', $this->fakeImageBytes());

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => ['parts' => [['text' => 'Maaf, ini bukan JSON {rusak']]],
                    ]],
                    'usageMetadata' => ['promptTokenCount' => 100, 'candidatesTokenCount' => 20],
                ])
                ->push([
                    'candidates' => [[
                        'content' => ['parts' => [['text' => '{"judul":"Ganci Bunga Mini","deskripsi":"Lucu untuk tas.\n\nDibuat rapi.","perawatan":["Lap perlahan"],"caption_medsos":"Gemas banget! #ganci"}']]],
                    ]],
                    'usageMetadata' => ['promptTokenCount' => 120, 'candidatesTokenCount' => 60],
                ]),
        ]);

        $job = new GenerateProductListing(
            generationId: 'gen-retry-ok',
            photoSources: [['disk' => 'public', 'path' => 'products/1.jpg', 'mime' => 'image/jpeg']],
            categoryName: 'Gantungan Kunci',
            typeLabel: 'Ready',
            optionsSummary: 'Tidak ada opsi khusus',
        );

        app()->call([$job, 'handle']);

        $cached = Cache::get(GenerateProductListing::cacheKey('gen-retry-ok'));
        $this->assertSame('completed', $cached['status']);
        $this->assertSame('Ganci Bunga Mini', $cached['data']['name']);
        $this->assertSame(2, AiLog::count());
    }

    public function test_job_menyimpan_error_ramah_bila_json_tetap_rusak_setelah_retry(): void
    {
        Storage::disk('public')->put('products/1.jpg', $this->fakeImageBytes());

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::sequence()
                ->push(['candidates' => [['content' => ['parts' => [['text' => '{invalid']]]]]])
                ->push(['candidates' => [['content' => ['parts' => [['text' => '{"judul":"Cuma judul"}']]]]]]),
        ]);

        $job = new GenerateProductListing(
            generationId: 'gen-retry-fail',
            photoSources: [['disk' => 'public', 'path' => 'products/1.jpg', 'mime' => 'image/jpeg']],
            categoryName: 'Tas',
            typeLabel: 'Pre-order',
            optionsSummary: 'Tidak ada opsi khusus',
        );

        app()->call([$job, 'handle']);

        $cached = Cache::get(GenerateProductListing::cacheKey('gen-retry-fail'));
        $this->assertSame('failed', $cached['status']);
        $this->assertStringContainsString('Generate Deskripsi', $cached['error']);
        $this->assertSame(2, AiLog::count());
    }

    public function test_komponen_menolak_generate_bila_belum_ada_foto(): void
    {
        Queue::fake();

        Livewire::test(ListingGenerator::class, [
            'photoRefs' => [],
            'categoryNames' => [(string) $this->category->id => 'Sarung Tumbler'],
            'typeLabels' => ['preorder' => 'Pre-order'],
        ])
            ->call('generate', (string) $this->category->id, 'preorder', [])
            ->assertSet('isGenerating', false)
            ->assertSee('Tambahkan minimal 1 foto produk dulu');

        Queue::assertNothingPushed();
    }

    public function test_komponen_memproses_foto_baru_di_form_dan_tidak_menyimpan_otomatis(): void
    {
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => '{"judul":"Sarung Tumbler Rajut Jinjing","deskripsi":"Bawa tumbler ke kampus makin praktis.\n\nCocok dipakai harian.","perawatan":["Cuci tangan dengan air dingin","Keringkan di tempat teduh"],"caption_medsos":"Tumbler aman dan estetik! #LoopieCarry"}',
                        ]],
                    ],
                ]],
                'usageMetadata' => ['promptTokenCount' => 250, 'candidatesTokenCount' => 95],
            ]),
        ]);

        $productWithPhoto = Product::factory()->create([
            'category_id' => $this->category->id,
            'type' => ProductType::Preorder,
        ])->refresh();
        $productWithPhoto->images()->create(['path' => 'products/existing.jpg', 'sort' => 1]);
        Storage::disk('public')->put('products/existing.jpg', $this->fakeImageBytes());

        // Pastikan integrasi melalui ProductsForm & ai-panel.blade.php berjalan mulus.
        Livewire::test(ProductsForm::class, ['product' => $productWithPhoto])
            ->assertSee('Memakai 1 foto pertama');

        $file = UploadedFile::fake()->image('tumbler.jpg', 400, 400);

        Livewire::test(ListingGenerator::class, [
            'photoRefs' => [[
                'source' => 'tmp',
                'real_path' => $file->getRealPath(),
                'mime' => 'image/jpeg',
            ]],
            'categoryNames' => [(string) $this->category->id => 'Sarung Tumbler'],
            'typeLabels' => ['preorder' => 'Pre-order'],
        ])
            ->call('generate', (string) $this->category->id, 'preorder', [
                ['name' => 'Warna', 'values' => [['value' => 'Pink'], ['value' => 'Cream']]],
            ])
            ->assertSet('isGenerating', false)
            ->assertSet('errorMessage', null)
            ->assertDispatched(
                'ai-listing-generated',
                name: 'Sarung Tumbler Rajut Jinjing',
                description: "Bawa tumbler ke kampus makin praktis.\n\nCocok dipakai harian.",
                care_info: "Cuci tangan dengan air dingin\nKeringkan di tempat teduh",
                caption_medsos: 'Tumbler aman dan estetik! #LoopieCarry',
            );

        // Hasil AI tidak otomatis menambah/menyimpan produk baru ke database.
        $this->assertSame(1, Product::count());
        $this->assertSame(1, AiLog::count());
    }

    public function test_komponen_polling_menunggu_queue_hingga_selesai(): void
    {
        Queue::fake();
        Storage::disk('public')->put('products/saved.webp', $this->fakeImageBytes());

        $component = Livewire::test(ListingGenerator::class, [
            'photoRefs' => [['source' => 'public', 'path' => 'products/saved.webp']],
            'categoryNames' => [(string) $this->category->id => 'Sarung Tumbler'],
            'typeLabels' => ['preorder' => 'Pre-order'],
        ])->call('generate', (string) $this->category->id, 'preorder', []);

        $component->assertSet('isGenerating', true)
            ->assertSee('Sedang membuat…');

        Queue::assertPushed(GenerateProductListing::class);

        $generationId = $component->get('generationId');

        Cache::put(GenerateProductListing::cacheKey($generationId), [
            'status' => 'completed',
            'data' => [
                'name' => 'Sarung Tumbler Manis',
                'description' => 'Deskripsi singkat.',
                'care_info' => "Cuci manual\nJangan disetrika",
                'caption_medsos' => 'Cek sekarang! #loopiecarry',
            ],
        ], now()->addMinutes(5));

        $component->call('checkStatus')
            ->assertSet('isGenerating', false)
            ->assertDispatched('ai-listing-generated', name: 'Sarung Tumbler Manis');
    }

    private function fakeImageBytes(): string
    {
        return UploadedFile::fake()->image('sample.jpg', 100, 100)->get();
    }
}
