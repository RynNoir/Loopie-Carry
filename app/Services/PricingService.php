<?php

namespace App\Services;

use App\Models\OptionValue;
use App\Models\Product;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Satu-satunya tempat menghitung harga. $selectedOptions berbentuk
 * [product_option_id => option_value_id].
 */
class PricingService
{
    /**
     * Harga satuan: harga dasar + harga tambahan opsi. Opsi boleh belum lengkap
     * (untuk total real-time), tetapi opsi yang bukan milik produk ditolak.
     *
     * @param  array<int|string, int|string>  $selectedOptions
     */
    public function price(Product $product, array $selectedOptions = []): int
    {
        return $product->base_price + $this->values($product, $selectedOptions)->sum('extra_price');
    }

    /**
     * Apakah semua grup opsi sudah dipilih.
     *
     * @param  array<int|string, int|string>  $selectedOptions
     */
    public function isComplete(Product $product, array $selectedOptions): bool
    {
        return $this->values($product, $selectedOptions)->count() === $product->options->count();
    }

    /**
     * Salinan opsi untuk disimpan di order_items.selected_options.
     *
     * @param  array<int|string, int|string>  $selectedOptions
     * @return list<array{option: string, value: string, extra_price: int}>
     */
    public function snapshot(Product $product, array $selectedOptions): array
    {
        return $this->values($product, $selectedOptions)->map(fn (OptionValue $value) => [
            'option' => $product->options->firstWhere('id', $value->product_option_id)->name,
            'value' => $value->value,
            'extra_price' => $value->extra_price,
        ])->values()->all();
    }

    /** Nominal DP dari subtotal produk (tanpa ongkir), dibulatkan ke atas. */
    public function downPayment(int $subtotal): int
    {
        return intdiv($subtotal * (int) setting('dp_percent', 50) + 99, 100);
    }

    /** @return Collection<int, OptionValue> */
    private function values(Product $product, array $selectedOptions): Collection
    {
        $product->loadMissing('options.values');

        foreach (array_keys($selectedOptions) as $optionId) {
            if (! $product->options->contains('id', (int) $optionId)) {
                throw new InvalidArgumentException('Opsi tidak tersedia untuk produk ini.');
            }
        }

        // Urut mengikuti urutan grup opsi produk.
        return $product->options
            ->filter(fn ($option) => isset($selectedOptions[$option->id]))
            ->map(fn ($option) => $option->values->firstWhere('id', (int) $selectedOptions[$option->id])
                ?? throw new InvalidArgumentException('Pilihan opsi tidak tersedia untuk produk ini.'))
            ->values()
            ->toBase();
    }
}
