<?php

namespace App\Livewire\Shop;

use App\Enums\ProductType;
use App\Models\Product;
use App\Services\CartService;
use App\Services\PricingService;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Component;

class ProductOptionPicker extends Component
{
    public Product $product;

    /** @var array<int, int> */
    public array $selectedOptions = [];

    public ?int $missingOptionId = null;

    public string $validationHint = '';

    public function mount(Product $product): void
    {
        $this->product = $product->loadMissing(['category', 'options.values']);
    }

    public function selectOption(int $optionId, int $valueId): void
    {
        $option = $this->product->options->firstWhere('id', $optionId);

        if (! $option || ! $option->values->contains('id', $valueId)) {
            throw new InvalidArgumentException('Pilihan opsi tidak tersedia untuk produk ini.');
        }

        $this->selectedOptions[$optionId] = $valueId;

        if ($this->missingOptionId === $optionId) {
            $this->missingOptionId = null;
            $this->validationHint = '';
        }
    }

    #[Computed]
    public function totalPrice(): int
    {
        return app(PricingService::class)->price($this->product, $this->selectedOptions);
    }

    #[Computed]
    public function dpAmount(): int
    {
        return app(PricingService::class)->downPayment($this->totalPrice);
    }

    /** @return list<string> */
    #[Computed]
    public function selectedOptionLabels(): array
    {
        return $this->product->options
            ->map(function ($option): ?string {
                $valueId = $this->selectedOptions[$option->id] ?? null;

                return $valueId ? $option->values->firstWhere('id', (int) $valueId)?->value : null;
            })
            ->filter()
            ->values()
            ->all();
    }

    #[Computed]
    public function whatsappUrl(): string
    {
        $phone = preg_replace('/\D/', '', (string) setting('admin_whatsapp', ''));

        if ($phone === '') {
            return '#';
        }

        $selectedLabels = $this->selectedOptionLabels;
        $optionText = $selectedLabels !== [] ? ' ('.implode(' · ', $selectedLabels).')' : '';
        $message = "Halo Loopie Carry, saya mau tanya {$this->product->name}{$optionText}.";

        return 'https://wa.me/'.$phone.'?text='.rawurlencode($message);
    }

    public function addToCart(PricingService $pricing, CartService $cart): void
    {
        if ($this->product->type === ProductType::Custom) {
            return;
        }

        if ($this->product->type === ProductType::Ready && $this->product->stock < 1) {
            $this->dispatch('toast', message: 'Stok produk ini sedang habis.', type: 'error');

            return;
        }

        if (! $pricing->isComplete($this->product, $this->selectedOptions)) {
            $missing = $this->product->options->first(
                fn ($option) => ! isset($this->selectedOptions[$option->id])
            );

            if ($missing) {
                $this->missingOptionId = $missing->id;
                $this->validationHint = "Pilih {$missing->name} dulu, ya.";
                $this->dispatch('scroll-to-option', optionId: $missing->id);
            }

            return;
        }

        $this->missingOptionId = null;
        $this->validationHint = '';

        try {
            $cart->add($this->product, $this->selectedOptions);
        } catch (InvalidArgumentException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');

            return;
        }

        $this->dispatch('cart-item-validated', productId: $this->product->id, selectedOptions: $this->selectedOptions);
        $this->dispatch('cart-updated', count: $cart->totalQty());
        $this->dispatch('toast', message: 'Yay, masuk keranjang!');
    }

    public function render(): View
    {
        return view('shop.partials.product-option-picker', [
            'dpPercent' => (int) setting('dp_percent', 50),
            'customUrl' => menu_url('custom'),
        ]);
    }
}
