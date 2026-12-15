<?php

namespace App\Livewire\Shop;

use App\Enums\ProductType;
use App\Services\CartService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;
use Livewire\Component;

class Cart extends Component
{
    public function increment(string $key, CartService $cart): void
    {
        $item = $cart->summary()['items']->firstWhere('key', $key);
        if (! $item) {
            return;
        }

        $this->applyQty($key, $item['qty'] + 1, $cart);
    }

    public function decrement(string $key, CartService $cart): void
    {
        $item = $cart->summary()['items']->firstWhere('key', $key);
        if (! $item) {
            return;
        }

        $this->applyQty($key, $item['qty'] - 1, $cart);
    }

    public function updateQty(string $key, int $qty, CartService $cart): void
    {
        $this->applyQty($key, $qty, $cart);
    }

    public function remove(string $key, CartService $cart): void
    {
        $cart->remove($key);

        $this->dispatch('cart-updated', count: $cart->totalQty());
        $this->dispatch('toast', message: 'Item dihapus dari keranjang.');
    }

    public function checkout(?string $type, CartService $cart): void
    {
        $summary = $cart->summary();

        if ($summary['total_qty'] === 0) {
            $this->dispatch('toast', message: 'Keranjangmu masih kosong.', type: 'error');

            return;
        }

        if ($summary['is_mixed'] && $type === null) {
            $this->dispatch('toast', message: 'Produk Ready Stock dan Pre-order tidak bisa digabung dalam satu checkout.', type: 'error');

            return;
        }

        $selectedType = $type !== null
            ? ProductType::tryFrom($type)
            : $summary['checkout_type'];

        if (! in_array($selectedType, [ProductType::Ready, ProductType::Preorder], true)) {
            $this->dispatch('toast', message: 'Pilih jenis pesanan untuk checkout terlebih dahulu.', type: 'error');

            return;
        }

        $checkoutItems = $cart->itemsForCheckout($selectedType);
        if ($checkoutItems->isEmpty()) {
            $this->dispatch('toast', message: 'Tidak ada item untuk tipe tersebut.', type: 'error');

            return;
        }

        if ($checkoutItems->contains('stock_exceeded', true)) {
            $this->dispatch('toast', message: 'Jumlah item melebihi stok yang tersedia. Sesuaikan dulu, ya.', type: 'error');

            return;
        }

        $cart->selectCheckoutType($selectedType);

        if (Route::has('checkout')) {
            $this->redirectRoute('checkout', navigate: false);

            return;
        }

        $this->dispatch('toast', message: "Siap checkout {$selectedType->label()}! Halaman checkout akan hadir di tahap berikutnya.");
    }

    private function applyQty(string $key, int $qty, CartService $cart): void
    {
        try {
            $cart->updateQty($key, $qty);
            $this->dispatch('cart-updated', count: $cart->totalQty());
        } catch (InvalidArgumentException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        }
    }

    public function render(CartService $cart): View
    {
        $summary = $cart->summary();
        $totalQty = $summary['total_qty'];
        $title = $totalQty > 0 ? "Keranjang Belanja ({$totalQty})" : 'Keranjang Belanja';

        return view('shop.cart', [
            'summary' => $summary,
        ])->layout('layouts::shop', [
            'title' => $title,
            'description' => 'Periksa daftar belanja rajutan handmade Anda sebelum melanjutkan ke checkout.',
            'back' => menu_url('catalog'),
            'hideBottomNav' => $totalQty > 0 && ! $summary['is_mixed'],
        ]);
    }
}
