<?php

namespace App\Services\AI;

use App\Models\AiLog;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** Layanan satu pintu untuk semua panggilan AI dan pencatatan log ke ai_logs. */
class AiClient
{
    /**
     * Kirim permintaan ke provider AI aktif dan catat hasilnya ke tabel ai_logs.
     *
     * @param  list<array{mime_type: string, data: string}>  $images
     * @return array{text: string, tokens_in: int, tokens_out: int, duration_ms: int, provider: string, model: string}
     */
    public function generate(
        string $feature,
        string $systemPrompt,
        string $userPrompt,
        array $images = [],
        ?string $inputSummary = null,
        bool $expectJson = false,
    ): array {
        $provider = strtolower(trim((string) config('ai.provider', 'gemini')));
        $apiKey = trim((string) config('ai.api_key'));
        $model = trim((string) config('ai.model'));

        if ($apiKey === '') {
            throw AiException::friendly('Kunci API AI belum diatur di .env (AI_API_KEY).');
        }

        if ($model === '') {
            throw AiException::friendly('Model AI belum diatur di .env (AI_MODEL).');
        }

        $start = hrtime(true);
        $outputText = '';
        $tokensIn = 0;
        $tokensOut = 0;

        try {
            $result = match ($provider) {
                'gemini' => $this->callGemini($apiKey, $model, $systemPrompt, $userPrompt, $images, $expectJson),
                default => throw AiException::friendly("Provider AI '{$provider}' belum didukung."),
            };

            $outputText = $result['text'];
            $tokensIn = $result['tokens_in'];
            $tokensOut = $result['tokens_out'];

            return [
                'text' => $outputText,
                'tokens_in' => $tokensIn,
                'tokens_out' => $tokensOut,
                'duration_ms' => $this->elapsedMs($start),
                'provider' => $provider,
                'model' => $model,
            ];
        } catch (AiException $e) {
            $outputText = $outputText !== '' ? $outputText : '[ERROR] '.$e->getMessage();

            throw $e;
        } finally {
            AiLog::create([
                'feature' => $feature,
                'provider' => $provider,
                'model' => $model,
                'input_summary' => Str::limit($inputSummary ?? $userPrompt, 1000),
                'output' => $outputText,
                'tokens_in' => $tokensIn,
                'tokens_out' => $tokensOut,
                'duration_ms' => $this->elapsedMs($start),
            ]);
        }
    }

    /**
     * Ekstrak array JSON dari teks respons AI (termasuk bila dibungkus markdown code fence).
     *
     * @return array<string, mixed>|null
     */
    public static function decodeJson(string $raw): ?array
    {
        $clean = trim($raw);

        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $clean, $matches)) {
            $clean = trim($matches[1]);
        }

        $decoded = json_decode($clean, true);

        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        $firstBrace = strpos($clean, '{');
        $lastBrace = strrpos($clean, '}');

        if ($firstBrace !== false && $lastBrace !== false && $lastBrace > $firstBrace) {
            $slice = substr($clean, $firstBrace, $lastBrace - $firstBrace + 1);
            $decoded = json_decode($slice, true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    /**
     * Panggil Gemini API generateContent dengan dukungan teks dan gambar inline.
     *
     * @param  list<array{mime_type: string, data: string}>  $images
     * @return array{text: string, tokens_in: int, tokens_out: int}
     */
    private function callGemini(
        string $apiKey,
        string $model,
        string $systemPrompt,
        string $userPrompt,
        array $images,
        bool $expectJson,
    ): array {
        $baseUrl = rtrim((string) config('ai.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $timeout = max(5, (int) config('ai.timeout', 30));
        $url = "{$baseUrl}/models/".rawurlencode($model).':generateContent';

        $parts = [['text' => $userPrompt]];

        foreach ($images as $image) {
            $parts[] = [
                'inlineData' => [
                    'mimeType' => $image['mime_type'],
                    'data' => $image['data'],
                ],
            ];
        }

        $generationConfig = ['temperature' => 0.7];
        if ($expectJson) {
            $generationConfig['responseMimeType'] = 'application/json';
        }

        $payload = [
            'systemInstruction' => [
                'parts' => [['text' => $systemPrompt]],
            ],
            'contents' => [
                ['role' => 'user', 'parts' => $parts],
            ],
            'generationConfig' => $generationConfig,
        ];

        try {
            $response = Http::timeout($timeout)
                ->withHeaders(['x-goog-api-key' => $apiKey])
                ->acceptJson()
                ->post($url, $payload);
        } catch (ConnectionException $e) {
            throw AiException::friendly('Koneksi ke layanan AI terputus atau melewati batas waktu. Coba lagi ya.', $e);
        }

        if ($response->failed()) {
            $status = $response->status();
            $message = match (true) {
                $status === 401 || $status === 403 => 'Autentikasi layanan AI ditolak. Periksa API key AI di pengaturan server.',
                $status === 429 => 'Layanan AI sedang sibuk (batas permintaan tercapai). Tunggu sebentar lalu coba lagi.',
                default => "Layanan AI gagal merespons (kode {$status}). Silakan coba lagi.",
            };

            throw AiException::friendly($message);
        }

        $body = $response->json();
        $responseParts = data_get($body, 'candidates.0.content.parts', []);
        $text = collect($responseParts)
            ->pluck('text')
            ->filter(fn ($value) => is_string($value) && $value !== '')
            ->implode("\n");

        if ($text === '') {
            throw AiException::friendly('AI tidak mengembalikan teks hasil. Coba lagi dengan foto yang lebih jelas.');
        }

        return [
            'text' => $text,
            'tokens_in' => (int) data_get($body, 'usageMetadata.promptTokenCount', 0),
            'tokens_out' => (int) data_get($body, 'usageMetadata.candidatesTokenCount', 0),
        ];
    }

    private function elapsedMs(int $startHrTime): int
    {
        return max(0, (int) round((hrtime(true) - $startHrTime) / 1_000_000));
    }
}
