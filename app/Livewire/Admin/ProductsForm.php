<?php

namespace App\Livewire\Admin;

use App\Enums\ProductType;
use App\Models\Category;
use App\Models\Product;
use App\Services\ImageUploader;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Form tambah & edit produk. */
class ProductsForm extends Component
{
    use WithFileUploads;

    private const MAX_PHOTOS = 8;

    private const NULLABLE = ['estimate_days_min', 'estimate_days_max', 'length_cm', 'width_cm', 'height_cm', 'description', 'care_info', 'caption_medsos'];

    #[Locked]
    public ?int $productId = null;

    #[Locked]
    public bool $wasActive = false;

    public string $name = '';

    public string $category_id = '';

    public string $type = 'preorder';

    public string $base_price = '';

    public string $stock = '';

    public string $estimate_days_min = '';

    public string $estimate_days_max = '';

    public string $weight_gram = '';

    public string $length_cm = '';

    public string $width_cm = '';

    public string $height_cm = '';

    public string $description = '';

    public string $care_info = '';

    public string $caption_medsos = '';

    public bool $is_featured = false;

    /** Foto yang sedang diunggah (satu per satu dari browser). */
    public $incoming = null;

    /** Foto baru yang belum disimpan: [nama file sementara => file]. */
    public array $pending = [];

    /** Urutan foto: "saved:<id>" atau "new:<nama file sementara>". */
    public array $photos = [];

    /** Grup opsi: [key, id, name, values: [key, id, value, color_hex, extra_price]]. */
    public array $options = [];

    public function mount(?Product $product = null): void
    {
        if (! $product?->exists) {
            return;
        }

        $this->productId = $product->id;
        $this->wasActive = $product->is_active;
        $this->type = $product->type->value;
        $this->is_featured = $product->is_featured;

        foreach (['name', 'category_id', 'base_price', 'stock', 'weight_gram', ...self::NULLABLE] as $field) {
            $this->{$field} = (string) $product->{$field};
        }

        $this->photos = $product->images->map(fn ($image) => "saved:{$image->id}")->all();
        $this->options = $product->options()->with('values')->get()->map(fn ($option) => [
            'key' => "o{$option->id}",
            'id' => $option->id,
            'name' => $option->name,
            'values' => $option->values->map(fn ($value) => [
                'key' => "v{$value->id}",
                'id' => $value->id,
                'value' => $value->value,
                'color_hex' => (string) $value->color_hex,
                'extra_price' => $value->extra_price ? (string) $value->extra_price : '',
            ])->all(),
        ])->all();
    }

    // ---- Foto ----

    public function updatedIncoming(): void
    {
        $file = $this->incoming;

        try {
            $this->validate(['incoming' => ImageUploader::RULES], ImageUploader::MESSAGES);

            if (count($this->photos) >= self::MAX_PHOTOS) {
                throw ValidationException::withMessages(['incoming' => 'Maksimal '.self::MAX_PHOTOS.' foto per produk.']);
            }
        } finally {
            $this->incoming = null;
        }

        // Titik di nama file akan dibaca Livewire sebagai tingkat array, jadi diganti.
        $id = str_replace('.', '_', $file->getFilename());
        $this->pending[$id] = $file;
        $this->photos[] = "new:{$id}";
        $this->resetValidation('photos');
    }

    /** Dipanggil saat foto diseret. */
    public function sortPhoto(string $key, int $position): void
    {
        if (! in_array($key, $this->photos, true)) {
            return;
        }

        $photos = array_values(array_diff($this->photos, [$key]));
        array_splice($photos, max(0, $position), 0, [$key]);
        $this->photos = $photos;
    }

    /** Geser foto lewat tombol (keyboard & HP). */
    public function movePhoto(string $key, int $step): void
    {
        $from = array_search($key, $this->photos, true);

        if ($from !== false) {
            $this->sortPhoto($key, min(count($this->photos) - 1, max(0, $from + $step)));
        }
    }

    public function removePhoto(string $key): void
    {
        $this->photos = array_values(array_diff($this->photos, [$key]));
        unset($this->pending[Str::after($key, ':')]);
    }

    // ---- Opsi variasi ----

    public function addOption(): void
    {
        $this->options[] = ['key' => Str::random(8), 'id' => null, 'name' => '', 'values' => [$this->blankValue()]];
    }

    public function removeOption(int $option): void
    {
        unset($this->options[$option]);
        $this->options = array_values($this->options);
        $this->resetValidation();
    }

    public function addValue(int $option): void
    {
        if (isset($this->options[$option])) {
            $this->options[$option]['values'][] = $this->blankValue();
        }
    }

    public function removeValue(int $option, int $value): void
    {
        if (isset($this->options[$option])) {
            unset($this->options[$option]['values'][$value]);
            $this->options[$option]['values'] = array_values($this->options[$option]['values']);
            $this->resetValidation();
        }
    }

    private function blankValue(): array
    {
        return ['key' => Str::random(8), 'id' => null, 'value' => '', 'color_hex' => '', 'extra_price' => ''];
    }

    // ---- Simpan ----

    public function saveDraft(ImageUploader $uploader)
    {
        return $this->save($uploader, publish: false);
    }

    public function publish(ImageUploader $uploader)
    {
        return $this->save($uploader, publish: true);
    }

    private function save(ImageUploader $uploader, bool $publish)
    {
        $this->cleanInput();

        try {
            $data = $this->validate($this->rulesFor($publish), $this->messages(), $this->attributeNames());
        } catch (ValidationException $e) {
            $this->dispatch('toast', message: 'Masih ada yang perlu dilengkapi.', type: 'error');

            throw $e;
        }

        $product = $this->productId ? Product::findOrFail($this->productId) : new Product;
        $stored = [];

        try {
            foreach ($this->photos as $key) {
                if ($file = $this->pendingFile($key)) {
                    $stored[$key] = $uploader->store($file, 'products', 'photos');
                }
            }

            $removed = DB::transaction(function () use ($product, $data, $publish, $stored) {
                $this->saveProduct($product, $data, $publish);
                $this->syncOptions($product, $data['options']);

                return $this->syncPhotos($product, $stored);
            });
        } catch (\Throwable $e) {
            array_map($uploader->delete(...), $stored);

            throw $e;
        }

        array_map($uploader->delete(...), $removed);
        session()->flash('toast', $publish ? 'Produk tampil di toko.' : 'Draf disimpan.');

        return $this->redirectRoute('admin.products.index');
    }

    private function saveProduct(Product $product, array $data, bool $publish): void
    {
        unset($data['options'], $data['photos']);

        foreach (self::NULLABLE as $field) {
            $data[$field] = ($data[$field] ?? '') === '' ? null : $data[$field];
        }

        $data['stock'] = $data['type'] === ProductType::Ready->value ? (int) $data['stock'] : 0;
        $data['is_active'] = $publish;

        // Slug sengaja tetap saat nama diganti agar tautan lama tidak rusak.
        if (! $product->exists) {
            $data['slug'] = $this->uniqueSlug($data['name']);
        }

        $product->fill($data)->save();
    }

    /** ID opsi yang masih ada dipertahankan karena dipakai keranjang pelanggan. */
    private function syncOptions(Product $product, array $options): void
    {
        $product->load('options.values');
        $keptOptions = [];

        foreach ($options as $i => $row) {
            $option = $product->options->firstWhere('id', $row['id'] ?? 0) ?? $product->options()->make();
            $option->fill(['name' => $row['name'], 'sort' => $i + 1])->save();
            $keptOptions[] = $option->id;
            $keptValues = [];

            foreach ($row['values'] as $j => $valueRow) {
                $value = $option->values->firstWhere('id', $valueRow['id'] ?? 0) ?? $option->values()->make();
                $value->fill([
                    'value' => $valueRow['value'],
                    'color_hex' => $valueRow['color_hex'] ?: null,
                    'extra_price' => (int) $valueRow['extra_price'],
                    'sort' => $j + 1,
                ])->save();
                $keptValues[] = $value->id;
            }

            $option->values()->whereNotIn('id', $keptValues)->delete();
        }

        $product->options()->whereNotIn('id', $keptOptions)->delete();
    }

    /** @return list<string> path foto yang dihapus */
    private function syncPhotos(Product $product, array $stored): array
    {
        $images = $product->images()->get()->keyBy('id');
        $kept = [];

        foreach ($this->photos as $i => $key) {
            if (isset($stored[$key])) {
                $product->images()->create(['path' => $stored[$key], 'sort' => $i + 1]);
            } elseif ($image = $images->get((int) Str::after($key, 'saved:'))) {
                $image->update(['sort' => $i + 1]);
                $kept[] = $image->id;
            }
        }

        $removed = $images->except($kept);
        $removed->each->delete();

        return $removed->pluck('path')->all();
    }

    private function pendingFile(string $key): mixed
    {
        return str_starts_with($key, 'new:') ? ($this->pending[Str::after($key, 'new:')] ?? null) : null;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'produk';
        $slug = $base;

        for ($i = 2; Product::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    // ---- Validasi ----

    /** Rapikan spasi, dan terima harga yang ditulis "55.000" atau "Rp55.000". */
    private function cleanInput(): void
    {
        $price = fn ($value) => preg_replace('/^Rp|[.\s]/i', '', trim((string) $value));

        $this->name = trim($this->name);
        $this->base_price = $price($this->base_price);

        foreach ($this->options as $i => $option) {
            $this->options[$i]['name'] = trim((string) ($option['name'] ?? ''));

            foreach ($option['values'] ?? [] as $j => $value) {
                $this->options[$i]['values'][$j]['value'] = trim((string) ($value['value'] ?? ''));
                $this->options[$i]['values'][$j]['color_hex'] = strtoupper(trim((string) ($value['color_hex'] ?? '')));
                $this->options[$i]['values'][$j]['extra_price'] = $price($value['extra_price'] ?? '');
            }
        }
    }

    private function rulesFor(bool $publish): array
    {
        $isReady = $this->type === ProductType::Ready->value;
        $dimension = [$this->needsDimensions() ? 'required' : 'nullable', 'integer', 'min:1', 'max:500'];
        $days = [$isReady ? 'nullable' : 'required', 'integer', 'min:1', 'max:365'];

        return [
            'name' => ['required', 'string', 'max:120'],
            'category_id' => ['required', 'exists:categories,id'],
            'type' => ['required', Rule::enum(ProductType::class)],
            'base_price' => ['required', 'integer', 'min:1', 'max:100000000'],
            'stock' => $isReady ? ['required', 'integer', 'min:0', 'max:100000'] : ['nullable'],
            'estimate_days_min' => $days,
            'estimate_days_max' => [...$days, ...(ctype_digit($this->estimate_days_min) ? ['gte:estimate_days_min'] : [])],
            'weight_gram' => ['required', 'integer', 'min:1', 'max:100000'],
            'length_cm' => $dimension,
            'width_cm' => $dimension,
            'height_cm' => $dimension,
            'description' => ['nullable', 'string', 'max:5000'],
            'care_info' => ['nullable', 'string', 'max:2000'],
            'caption_medsos' => ['nullable', 'string', 'max:2200'],
            'is_featured' => ['boolean'],
            'photos' => ['array', $publish ? 'min:1' : 'min:0', 'max:'.self::MAX_PHOTOS],
            'options' => ['array', 'max:5'],
            'options.*.id' => ['nullable', 'integer'],
            'options.*.name' => ['required', 'string', 'max:50', 'distinct:ignore_case'],
            'options.*.values' => ['required', 'array', 'min:1', 'max:30', $this->uniqueValues(...)],
            'options.*.values.*.id' => ['nullable', 'integer'],
            'options.*.values.*.value' => ['required', 'string', 'max:50'],
            'options.*.values.*.color_hex' => ['nullable', 'regex:/^#[0-9A-F]{6}$/'],
            'options.*.values.*.extra_price' => ['nullable', 'integer', 'min:0', 'max:100000000'],
        ];
    }

    private function uniqueValues(string $attribute, mixed $values, \Closure $fail): void
    {
        $names = collect($values)->pluck('value')->filter()->map(fn ($name) => mb_strtolower($name));

        if ($names->duplicates()->isNotEmpty()) {
            $fail('Ada pilihan yang namanya sama di grup ini.');
        }
    }

    protected function messages(): array
    {
        return [
            'photos.min' => 'Tambahkan minimal 1 foto sebelum dipublikasikan.',
            'photos.max' => 'Maksimal '.self::MAX_PHOTOS.' foto per produk.',
            'estimate_days_max.gte' => 'Estimasi terlama tidak boleh kurang dari tercepat.',
            'options.max' => 'Maksimal 5 grup opsi.',
            'options.*.name.distinct' => 'Nama grup tidak boleh sama.',
            'options.*.values.required' => 'Tambahkan minimal 1 pilihan.',
            'options.*.values.*.color_hex.regex' => 'Tulis warna seperti #E8B4B8.',
        ];
    }

    private function attributeNames(): array
    {
        return [
            'name' => 'nama produk', 'category_id' => 'kategori', 'type' => 'tipe produk', 'base_price' => 'harga dasar',
            'stock' => 'stok', 'estimate_days_min' => 'estimasi tercepat', 'estimate_days_max' => 'estimasi terlama',
            'weight_gram' => 'berat', 'length_cm' => 'panjang', 'width_cm' => 'lebar', 'height_cm' => 'tinggi',
            'description' => 'deskripsi', 'care_info' => 'info perawatan', 'caption_medsos' => 'caption',
            'options.*.name' => 'nama grup', 'options.*.values' => 'pilihan', 'options.*.values.*.value' => 'nama pilihan',
            'options.*.values.*.extra_price' => 'harga tambahan',
        ];
    }

    private function needsDimensions(): bool
    {
        $slug = Category::whereKey($this->category_id)->value('slug');

        return in_array($slug, config('loopie.dimension_required_categories'), true);
    }

    public function render()
    {
        $images = $this->productId ? Product::find($this->productId)?->images->keyBy('id') : null;

        return view('admin.products.form', [
            'categories' => Category::orderBy('sort')->get(),
            'types' => ProductType::cases(),
            'isReady' => $this->type === ProductType::Ready->value,
            'needsDimensions' => $this->needsDimensions(),
            'maxPhotos' => self::MAX_PHOTOS,
            'photoUrls' => collect($this->photos)->mapWithKeys(fn ($key) => [
                $key => $this->pendingFile($key)?->temporaryUrl() ?? $images?->get((int) Str::after($key, 'saved:'))?->url(),
            ])->filter(),
        ])->layout('layouts::admin', ['title' => $this->productId ? 'Edit Produk' : 'Tambah Produk Baru']);
    }
}
