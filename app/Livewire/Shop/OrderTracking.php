<?php

namespace App\Livewire\Shop;

use App\Services\OrderTrackingService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts::shop', [
    'title' => 'Lacak Pesanan',
    'description' => 'Pantau status produksi, pembayaran, dan pengiriman pesanan Loopie Carry Anda.',
])]
class OrderTracking extends Component
{
    public string $code = '';

    public string $phone = '';

    public string $lookupError = '';

    #[Locked]
    public ?int $verifiedOrderId = null;

    #[Locked]
    public string $verifiedCanonicalPhone = '';

    public function mount(): void
    {
        // Hanya isi kolom input kode dari URL; jangan pernah menampilkan detail tanpa verifikasi nomor HP.
        $prefill = trim((string) request()->query('kode', ''));
        if ($prefill !== '') {
            $this->code = strtoupper(ltrim($prefill, '#'));
        }
    }

    public function search(OrderTrackingService $tracking): void
    {
        $this->code = $tracking->normalizeCode($this->code);
        $this->phone = trim($this->phone);
        $this->lookupError = '';

        $this->validate([
            'code' => ['required', 'string', 'max:30'],
            'phone' => ['required', 'string', 'max:25'],
        ], [
            'code.required' => 'Masukkan kode pesanan terlebih dahulu.',
            'phone.required' => 'Masukkan nomor HP yang digunakan saat memesan.',
        ]);

        $result = $tracking->lookup($this->code, $this->phone, (string) request()->ip());

        if (! $result['found'] || ! $result['order']) {
            $this->verifiedOrderId = null;
            $this->verifiedCanonicalPhone = '';
            $this->lookupError = (string) $result['message'];

            return;
        }

        $this->verifiedOrderId = $result['order']->id;
        $this->verifiedCanonicalPhone = $tracking->normalizePhone($this->phone);
    }

    public function resetLookup(): void
    {
        $this->verifiedOrderId = null;
        $this->verifiedCanonicalPhone = '';
        $this->lookupError = '';
        $this->reset(['code', 'phone']);
        $this->resetValidation();
    }

    public function render(OrderTrackingService $tracking): View
    {
        $order = $this->verifiedOrderId !== null
            ? $tracking->findVerified($this->verifiedOrderId, $this->verifiedCanonicalPhone)
            : null;

        if ($this->verifiedOrderId !== null && $order === null) {
            $this->verifiedOrderId = null;
            $this->verifiedCanonicalPhone = '';
        }

        $presented = $order ? $tracking->present($order) : null;

        return view('shop.tracking', [
            'order' => $order,
            'presented' => $presented,
        ]);
    }
}
