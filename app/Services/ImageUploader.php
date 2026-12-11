<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\Exceptions\ImageException;
use Intervention\Image\ImageManager;

/** Menyimpan foto: maks 1600 px, WebP, tanpa data EXIF (lokasi dll.). */
class ImageUploader
{
    /** Aturan validasi untuk satu foto yang diunggah. */
    public const RULES = ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=8000,max_height=8000'];

    public const MESSAGES = [
        'max' => 'Ukuran foto maksimal 5 MB.',
        'dimensions' => 'Foto terlalu besar, maksimal 8000 x 8000 piksel.',
        'mimes' => 'Foto harus berformat JPG, PNG, atau WebP.',
        'image' => 'Foto harus berformat JPG, PNG, atau WebP.',
        'required' => 'Pilih foto terlebih dahulu.',
    ];

    private const MAX_SIDE = 1600;

    /** @return string path di disk public */
    public function store(UploadedFile $file, string $folder, string $errorKey = 'photo'): string
    {
        // Foto HP 12 MP atau lebih butuh memori besar saat dibuka.
        if (($limit = ini_parse_quantity(ini_get('memory_limit'))) > 0 && $limit < 512 * 1024 * 1024) {
            ini_set('memory_limit', '512M');
        }

        try {
            // Dikecilkan dulu baru diputar agar hemat memori.
            $image = ImageManager::usingDriver(Driver::class, autoOrientation: false, decodeAnimation: false)
                ->decodePath($file->getRealPath())
                ->scaleDown(self::MAX_SIDE, self::MAX_SIDE)
                ->orient()
                ->encode(new WebpEncoder(quality: 82, strip: true));
        } catch (ImageException) {
            throw ValidationException::withMessages([$errorKey => 'Foto tidak bisa dibaca. Coba foto lain, ya.']);
        }

        $path = $folder.'/'.Str::ulid().'.webp';
        Storage::disk('public')->put($path, (string) $image);

        return $path;
    }

    /** Hapus foto hasil unggahan; gambar pengganti (placeholder) dipakai bersama, jadi dibiarkan. */
    public function delete(?string $path): void
    {
        if ($path && ! str_starts_with($path, 'placeholder/')) {
            Storage::disk('public')->delete($path);
        }
    }
}
