<?php

namespace App\Livewire\Shop;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\ImageUploader;
use App\Services\PaymentService;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts::shop', ['title' => 'Pembayaran Pesanan', 'hideBottomNav' => true])]
class ManualPayment extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $orderId;

    public $proof = null;

    public function mount(Order $order): void
    {
        $this->orderId = $order->id;
    }

    public function updatedProof(): void
    {
        if ($this->proof === null) {
            return;
        }

        $this->validateOnly('proof', [
            'proof' => ImageUploader::RULES,
        ], ImageUploader::MESSAGES);
    }

    public function submitProof(PaymentService $payments): void
    {
        $this->validate([
            'proof' => ImageUploader::RULES,
        ], ImageUploader::MESSAGES, [
            'proof' => 'bukti transfer',
        ]);

        try {
            $payments->uploadProof($this->orderId, $this->proof);
            $this->proof = null;
            $this->dispatch('toast', message: 'Bukti transfer terkirim! Menunggu verifikasi admin.');
        } catch (InvalidArgumentException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        }
    }

    public function render(PaymentService $payments)
    {
        $order = Order::query()
            ->with(['items', 'payments' => fn ($query) => $query->latest('id')])
            ->findOrFail($this->orderId);

        $activePayment = $payments->activePaymentFor($order);
        $latestPayment = $order->payments->first();
        $lastRejected = $order->payments
            ->where('status', PaymentStatus::Rejected)
            ->first();

        $banks = setting('bank_accounts', []);
        $qrisPath = setting('qris_image');
        $qrisUrl = is_string($qrisPath) && $qrisPath !== '' ? Storage::disk('public')->url($qrisPath) : null;

        $canUpload = in_array($order->status, [
            OrderStatus::MenungguDp,
            OrderStatus::MenungguPelunasan,
            OrderStatus::MenungguPembayaran,
        ], true)
            && $activePayment !== null
            && in_array($activePayment->status, [
                PaymentStatus::Pending,
                PaymentStatus::MenungguVerifikasi,
                PaymentStatus::Rejected,
            ], true)
            && (! $activePayment->expires_at || $activePayment->expires_at->isFuture() || $activePayment->status === PaymentStatus::MenungguVerifikasi);

        return view('shop.payment', [
            'order' => $order,
            'activePayment' => $activePayment ?? $latestPayment,
            'lastRejected' => $lastRejected,
            'banks' => is_array($banks) ? $banks : [],
            'qrisUrl' => $qrisUrl,
            'canUpload' => $canUpload,
            'resultPhotoUrl' => $order->result_photo_path ? Storage::disk('public')->url($order->result_photo_path) : null,
            'proofPreviewUrl' => $this->proof !== null && ! $this->getErrorBag()->has('proof') ? $this->proof->temporaryUrl() : null,
        ]);
    }
}
