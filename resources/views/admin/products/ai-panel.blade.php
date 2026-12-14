@php
    $aiSelectedKeys = array_slice($photos ?? [], 0, 3);
    $aiSavedIds = collect($aiSelectedKeys)
        ->filter(fn (string $key) => str_starts_with($key, 'saved:'))
        ->map(fn (string $key) => (int) \Illuminate\Support\Str::after($key, 'saved:'))
        ->values()
        ->all();

    $aiSavedPaths = $aiSavedIds !== []
        ? \App\Models\ProductImage::whereIn('id', $aiSavedIds)->pluck('path', 'id')->all()
        : [];

    $aiPhotoRefs = [];
    foreach ($aiSelectedKeys as $aiKey) {
        if (str_starts_with($aiKey, 'saved:')) {
            $id = (int) \Illuminate\Support\Str::after($aiKey, 'saved:');
            if (isset($aiSavedPaths[$id])) {
                $aiPhotoRefs[] = [
                    'source' => 'public',
                    'path' => $aiSavedPaths[$id],
                ];
            }
        } elseif (str_starts_with($aiKey, 'new:')) {
            $tmpId = \Illuminate\Support\Str::after($aiKey, 'new:');
            $file = $pending[$tmpId] ?? null;
            if ($file instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile) {
                $aiPhotoRefs[] = [
                    'source' => 'tmp',
                    'real_path' => $file->getRealPath(),
                    'mime' => $file->getMimeType(),
                ];
            }
        }
    }

    $aiCategoryNames = ($categories ?? collect())->pluck('name', 'id')->map(fn ($name) => (string) $name)->all();
    $aiTypeLabels = collect($types ?? [])->mapWithKeys(fn ($item) => [$item->value => $item->label()])->all();
@endphp

<livewire:ai.listing-generator
    :photo-refs="$aiPhotoRefs"
    :category-names="$aiCategoryNames"
    :type-labels="$aiTypeLabels"
/>
