<?php

namespace App\Livewire\Ai;

use App\Jobs\GenerateProductListing;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Reactive;
use Livewire\Component;

/** Panel "Buat dengan AI" pada form tambah/edit produk admin. */
class ListingGenerator extends Component
{
    #[Reactive]
    public array $photoRefs = [];

    /** @var array<string, string> */
    #[Locked]
    public array $categoryNames = [];

    /** @var array<string, string> */
    #[Locked]
    public array $typeLabels = [];

    #[Locked]
    public ?string $generationId = null;

    #[Locked]
    public bool $isGenerating = false;

    public ?string $errorMessage = null;

    public ?string $statusMessage = null;

    public function generate(string $categoryId = '', string $type = 'preorder', array $options = []): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->errorMessage = null;
        $this->statusMessage = null;

        if ($this->isGenerating) {
            return;
        }

        $generationId = (string) Str::ulid();
        $photoSources = $this->stagePhotos($generationId);

        if ($photoSources === []) {
            $this->errorMessage = 'Tambahkan minimal 1 foto produk dulu untuk membuat deskripsi dengan AI.';

            return;
        }

        $categoryName = $this->categoryNames[$categoryId] ?? 'Belum dipilih';
        $typeLabel = $this->typeLabels[$type] ?? $type;
        $optionsSummary = $this->formatOptions($options);

        $this->generationId = $generationId;
        $this->isGenerating = true;

        Cache::put(GenerateProductListing::cacheKey($generationId), [
            'status' => 'pending',
        ], now()->addMinutes(15));

        GenerateProductListing::dispatch(
            generationId: $generationId,
            photoSources: $photoSources,
            categoryName: $categoryName,
            typeLabel: $typeLabel,
            optionsSummary: $optionsSummary,
        );

        // Jika queue memakai driver sync (mis. saat test), hasil sudah langsung tersedia.
        $this->checkStatus();
    }

    public function checkStatus(): void
    {
        if (! $this->isGenerating || ! $this->generationId) {
            return;
        }

        $result = Cache::get(GenerateProductListing::cacheKey($this->generationId));

        if (! is_array($result)) {
            $this->isGenerating = false;
            $this->errorMessage = 'Proses AI kedaluwarsa. Silakan klik Generate Deskripsi lagi.';

            return;
        }

        $status = $result['status'] ?? 'pending';

        if ($status === 'pending') {
            return;
        }

        $this->isGenerating = false;
        Cache::forget(GenerateProductListing::cacheKey($this->generationId));

        if ($status === 'completed' && is_array($result['data'] ?? null)) {
            $this->statusMessage = 'Hasil AI sudah diisikan ke Nama produk, Deskripsi, Info perawatan, dan Caption.';
            $this->dispatch('ai-listing-generated', ...$result['data']);

            return;
        }

        $this->errorMessage = is_string($result['error'] ?? null)
            ? $result['error']
            : 'Gagal membuat deskripsi AI. Silakan coba lagi.';
    }

    /**
     * Siapkan maksimal 3 foto produk untuk dikirim ke queue job.
     *
     * @return list<array{disk: string, path: string, mime: ?string}>
     */
    private function stagePhotos(string $generationId): array
    {
        $sources = [];

        foreach (array_slice($this->photoRefs, 0, 3) as $index => $ref) {
            if (! is_array($ref)) {
                continue;
            }

            $source = $ref['source'] ?? '';

            if ($source === 'public' && is_string($ref['path'] ?? null) && Storage::disk('public')->exists($ref['path'])) {
                $sources[] = [
                    'disk' => 'public',
                    'path' => $ref['path'],
                    'mime' => is_string($ref['mime'] ?? null) ? $ref['mime'] : null,
                ];

                continue;
            }

            if ($source === 'tmp' && is_string($ref['real_path'] ?? null) && $this->isAllowedTempFile($ref['real_path'])) {
                $bytes = @file_get_contents($ref['real_path']);

                if (! is_string($bytes) || $bytes === '') {
                    continue;
                }

                $mime = is_string($ref['mime'] ?? null) ? $ref['mime'] : 'image/jpeg';
                $ext = match ($mime) {
                    'image/png' => 'png',
                    'image/webp' => 'webp',
                    default => 'jpg',
                };
                $stagedPath = "ai-tmp/{$generationId}/{$index}.{$ext}";
                Storage::disk('local')->put($stagedPath, $bytes);

                $sources[] = [
                    'disk' => 'local',
                    'path' => $stagedPath,
                    'mime' => $mime,
                ];
            }
        }

        return $sources;
    }

    private function isAllowedTempFile(string $realPath): bool
    {
        $resolved = realpath($realPath);

        if ($resolved === false || ! is_file($resolved)) {
            return false;
        }

        $allowedRoots = array_filter([
            realpath(storage_path()),
            realpath(sys_get_temp_dir()),
        ]);

        foreach ($allowedRoots as $root) {
            if (str_starts_with($resolved, $root)) {
                return true;
            }
        }

        return false;
    }

    private function formatOptions(array $options): string
    {
        $groups = [];

        foreach ($options as $option) {
            if (! is_array($option)) {
                continue;
            }

            $name = trim((string) ($option['name'] ?? ''));
            $values = collect($option['values'] ?? [])
                ->map(fn ($item) => is_array($item) ? trim((string) ($item['value'] ?? '')) : '')
                ->filter()
                ->values()
                ->all();

            if ($name !== '' && $values !== []) {
                $groups[] = "{$name}: ".implode(', ', $values);
            } elseif ($values !== []) {
                $groups[] = implode(', ', $values);
            }
        }

        return $groups !== [] ? implode('; ', $groups) : 'Tidak ada opsi khusus';
    }

    public function render()
    {
        return view('livewire.ai.listing-generator', [
            'photoCount' => min(3, count($this->photoRefs)),
        ]);
    }
}
