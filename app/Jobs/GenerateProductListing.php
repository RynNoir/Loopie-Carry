<?php

namespace App\Jobs;

use App\Services\AI\AiClient;
use App\Services\AI\AiException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/** Membuat draf judul, deskripsi, perawatan, dan caption medsos produk dari 1-3 foto. */
class GenerateProductListing implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    private const CACHE_TTL_MINUTES = 15;

    /**
     * @param  list<array{disk: string, path: string, mime?: string|null}>  $photoSources
     */
    public function __construct(
        public readonly string $generationId,
        public readonly array $photoSources,
        public readonly string $categoryName,
        public readonly string $typeLabel,
        public readonly string $optionsSummary,
    ) {}

    public static function cacheKey(string $generationId): string
    {
        return "ai:listing:{$generationId}";
    }

    public function handle(AiClient $ai): void
    {
        try {
            $images = $this->loadImages();
            $systemPrompt = $this->buildSystemPrompt();
            $inputSummary = sprintf(
                'F06 listing: foto=%d, kategori=%s, tipe=%s, opsi=%s',
                count($images),
                $this->categoryName,
                $this->typeLabel,
                $this->optionsSummary,
            );

            $parsed = null;
            $baseUserPrompt = 'Buatkan judul, deskripsi produk, poin perawatan, dan caption media sosial berdasarkan foto serta informasi produk ini.';

            for ($attempt = 1; $attempt <= 2; $attempt++) {
                $userPrompt = $attempt === 1
                    ? $baseUserPrompt
                    : $baseUserPrompt.' Respons sebelumnya tidak valid. Kembalikan HANYA JSON valid dengan key judul, deskripsi, perawatan (array teks), dan caption_medsos.';

                $response = $ai->generate(
                    feature: 'listing_generator',
                    systemPrompt: $systemPrompt,
                    userPrompt: $userPrompt,
                    images: $images,
                    inputSummary: $inputSummary,
                    expectJson: true,
                );

                $parsed = $this->parseAndValidate($response['text']);

                if ($parsed !== null) {
                    break;
                }
            }

            if ($parsed === null) {
                $this->storeFailed('AI belum menghasilkan format deskripsi yang sesuai. Silakan coba klik Generate Deskripsi lagi.');

                return;
            }

            Cache::put(self::cacheKey($this->generationId), [
                'status' => 'completed',
                'data' => $parsed,
            ], now()->addMinutes(self::CACHE_TTL_MINUTES));
        } catch (AiException $e) {
            $this->storeFailed($e->getMessage());
        } catch (\Throwable) {
            $this->storeFailed('Terjadi kendala saat membuat deskripsi AI. Silakan coba lagi.');
        } finally {
            $this->cleanupTempDirectory();
        }
    }

    public function failed(\Throwable $exception): void
    {
        $this->storeFailed('Terjadi kendala saat membuat deskripsi AI. Silakan coba lagi.');
        $this->cleanupTempDirectory();
    }

    public function buildSystemPrompt(): string
    {
        return strtr(
            implode("\n", [
                'Kamu copywriter untuk toko rajutan handmade "Loopie Carry".',
                'Tulis dalam Bahasa Indonesia yang hangat dan santai untuk Gen Z.',
                'Kategori: {kategori}',
                'Tipe: {tipe}',
                'Opsi: {opsi}',
                'Berdasarkan foto dan data produk, kembalikan HANYA JSON:',
                '{"judul":"...","deskripsi":"2-3 paragraf","perawatan":["..."],"caption_medsos":"... #hashtag"}',
                'Jangan menyebut harga, diskon, atau waktu pengerjaan.',
                'Jangan mengarang bahan atau ukuran yang tidak diketahui.',
                'Judul maksimal 8 kata, tanpa nama toko.',
                'Jangan membuat nama seri atau koleksi.',
                'Jangan mengklaim kenyamanan, kekuatan, atau kelenturan produk.',
            ]),
            [
                '{kategori}' => $this->categoryName !== '' ? $this->categoryName : 'Belum dipilih',
                '{tipe}' => $this->typeLabel !== '' ? $this->typeLabel : 'Pre-order',
                '{opsi}' => $this->optionsSummary !== '' ? $this->optionsSummary : 'Tidak ada opsi khusus',
            ]
        );
    }

    /**
     * @return list<array{mime_type: string, data: string}>
     */
    private function loadImages(): array
    {
        $images = [];
        $finfo = new \finfo(FILEINFO_MIME_TYPE);

        foreach (array_slice($this->photoSources, 0, 3) as $source) {
            $disk = $source['disk'] ?? '';
            $path = $source['path'] ?? '';

            if ($disk === '' || $path === '' || ! Storage::disk($disk)->exists($path)) {
                continue;
            }

            $bytes = Storage::disk($disk)->get($path);

            if (! is_string($bytes) || $bytes === '') {
                continue;
            }

            $mime = $source['mime'] ?? null;

            if (! is_string($mime) || ! str_starts_with($mime, 'image/')) {
                $detected = $finfo->buffer($bytes);
                $mime = is_string($detected) && str_starts_with($detected, 'image/') ? $detected : 'image/jpeg';
            }

            $images[] = [
                'mime_type' => $mime,
                'data' => base64_encode($bytes),
            ];
        }

        if ($images === []) {
            throw AiException::friendly('Foto produk belum terbaca oleh AI. Tambahkan atau unggah ulang foto lalu coba lagi.');
        }

        return $images;
    }

    /**
     * @return array{name: string, description: string, care_info: string, caption_medsos: string}|null
     */
    private function parseAndValidate(string $raw): ?array
    {
        $decoded = AiClient::decodeJson($raw);

        if ($decoded === null) {
            return null;
        }

        $judul = isset($decoded['judul']) && is_string($decoded['judul']) ? trim($decoded['judul']) : '';
        $deskripsi = isset($decoded['deskripsi']) && is_string($decoded['deskripsi']) ? trim($decoded['deskripsi']) : '';
        $caption = isset($decoded['caption_medsos']) && is_string($decoded['caption_medsos']) ? trim($decoded['caption_medsos']) : '';
        $perawatanRaw = $decoded['perawatan'] ?? null;

        if ($judul === '' || $deskripsi === '' || $caption === '' || ! is_array($perawatanRaw)) {
            return null;
        }

        $careLines = [];
        foreach ($perawatanRaw as $item) {
            if (is_string($item)) {
                $line = trim($item);
                if ($line !== '') {
                    $careLines[] = $line;
                }
            }
        }

        if ($careLines === []) {
            return null;
        }

        return [
            'name' => $judul,
            'description' => $deskripsi,
            'care_info' => implode("\n", $careLines),
            'caption_medsos' => $caption,
        ];
    }

    private function storeFailed(string $message): void
    {
        Cache::put(self::cacheKey($this->generationId), [
            'status' => 'failed',
            'error' => $message,
        ], now()->addMinutes(self::CACHE_TTL_MINUTES));
    }

    private function cleanupTempDirectory(): void
    {
        Storage::disk('local')->deleteDirectory("ai-tmp/{$this->generationId}");
    }
}
