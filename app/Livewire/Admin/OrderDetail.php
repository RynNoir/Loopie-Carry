<?php

namespace App\Livewire\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductType;
use App\Exceptions\InvalidStatusTransition;
use App\Models\Order;
use App\Services\AdminOrderService;
use App\Services\ImageUploader;
use App\Services\PaymentService;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts::admin', ['title' => 'Detail Pesanan'])]
class OrderDetail extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $orderId;

    public $resultPhoto = null;

    public string $actual_weight_gram = '';

    public string $shipping_cost = '';

    public string $courier = '';

    public string $courier_service = '';

    public string $tracking_number = '';

    public string $cancel_reason = '';

    public bool $showCancelForm = false;

    public bool $showRejectPaymentForm = false;

    public string $paymentRejectReason = '';

    public bool $statusJustChanged = false;

    public ?string $shippingPreviewNote = null;

    public function mount(Order $order): void
    {
        $this->orderId = $order->id;
        $this->syncFormFields($order);
    }

    public function updatedResultPhoto(): void
    {
        if ($this->resultPhoto === null) {
            return;
        }

        $this->validateOnly('resultPhoto', [
            'resultPhoto' => ImageUploader::RULES,
        ], ImageUploader::MESSAGES);
    }

    public function approvePayment(int $paymentId, PaymentService $payments): void
    {
        try {
            $payment = $payments->approve($paymentId);
            $this->showRejectPaymentForm = false;
            $this->paymentRejectReason = '';
            $this->onStatusChanged($payment->order, "Pembayaran pesanan #{$payment->order->code} diterima ({$payment->order->status->label()}).");
        } catch (InvalidStatusTransition|InvalidArgumentException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        }
    }

    public function rejectPayment(int $paymentId, PaymentService $payments): void
    {
        $validated = $this->validate([
            'paymentRejectReason' => ['required', 'string', 'max:255'],
        ], [], [
            'paymentRejectReason' => 'alasan penolakan',
        ]);

        try {
            $payment = $payments->reject($paymentId, $validated['paymentRejectReason']);
            $this->showRejectPaymentForm = false;
            $this->paymentRejectReason = '';
            $this->dispatch('toast', message: "Bukti pembayaran #{$payment->order->code} ditolak.");
        } catch (InvalidStatusTransition|InvalidArgumentException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        }
    }

    public function startProduction(AdminOrderService $service): void
    {
        try {
            $order = $service->startProduction($this->orderId);
            $this->onStatusChanged($order, "Pesanan #{$order->code} mulai diproduksi.");
        } catch (InvalidStatusTransition $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        }
    }

    public function recalculateShipping(AdminOrderService $service): void
    {
        $validated = $this->validate([
            'actual_weight_gram' => ['required', 'integer', 'min:1', 'max:100000'],
        ], [], [
            'actual_weight_gram' => 'berat aktual',
        ]);

        $order = Order::query()->findOrFail($this->orderId);
        $quote = $service->quoteShippingForActualWeight($order, (int) $validated['actual_weight_gram']);

        if ($quote['fallback'] || $quote['shipping_cost'] === null) {
            $this->shippingPreviewNote = 'Ongkir otomatis belum tersedia (berat tagihan '.$quote['billable_weight_gram'].' g). Isi nominal ongkir secara manual.';

            return;
        }

        $this->shipping_cost = (string) $quote['shipping_cost'];
        $this->courier = (string) ($quote['courier'] ?? $this->courier);
        $this->courier_service = (string) ($quote['courier_service'] ?? $this->courier_service);
        $this->shippingPreviewNote = 'Ongkir dihitung ulang: '.rupiah($quote['shipping_cost']).' ('.strtoupper((string) $quote['courier']).' '.$quote['courier_service'].', berat tagihan '.$quote['billable_weight_gram'].' g).';
    }

    public function uploadResultPhoto(AdminOrderService $service): void
    {
        $order = Order::query()->findOrFail($this->orderId);

        $rules = [
            'resultPhoto' => ImageUploader::RULES,
        ];

        if ($order->type === ProductType::Custom) {
            $rules['actual_weight_gram'] = ['required', 'integer', 'min:1', 'max:100000'];
        }

        if ($order->shipping_cost === null || $this->shipping_cost !== '') {
            $rules['shipping_cost'] = [$order->shipping_cost === null ? 'required' : 'nullable', 'integer', 'min:0', 'max:10000000'];
        }

        $validated = $this->validate($rules, ImageUploader::MESSAGES, [
            'resultPhoto' => 'foto hasil',
            'actual_weight_gram' => 'berat aktual',
            'shipping_cost' => 'ongkos kirim',
        ]);

        $actualWeight = isset($validated['actual_weight_gram']) ? (int) $validated['actual_weight_gram'] : null;
        $shippingOverride = isset($validated['shipping_cost']) && $validated['shipping_cost'] !== ''
            ? (int) $validated['shipping_cost']
            : null;

        try {
            $updated = $service->uploadResultPhoto(
                $this->orderId,
                $this->resultPhoto,
                $actualWeight,
                $shippingOverride,
            );

            $this->resultPhoto = null;
            $this->shippingPreviewNote = null;
            $this->onStatusChanged($updated, "Foto hasil pesanan #{$updated->code} diunggah dan tagihan pelunasan dibuat.");
        } catch (InvalidStatusTransition|InvalidArgumentException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        }
    }

    public function requestRemainingPayment(AdminOrderService $service): void
    {
        try {
            $order = $service->requestRemainingPayment($this->orderId);
            $this->onStatusChanged($order, "Tagihan pelunasan untuk #{$order->code} siap dibayar pembeli.");
        } catch (InvalidStatusTransition $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        }
    }

    public function markPacked(AdminOrderService $service): void
    {
        try {
            $order = $service->markPacked($this->orderId);
            $this->onStatusChanged($order, "Pesanan #{$order->code} ditandai sedang dikemas.");
        } catch (InvalidStatusTransition $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        }
    }

    public function shipOrder(AdminOrderService $service): void
    {
        $validated = $this->validate([
            'courier' => ['required', 'string', 'max:50'],
            'courier_service' => ['nullable', 'string', 'max:50'],
            'tracking_number' => ['required', 'string', 'max:100'],
        ], [], [
            'courier' => 'kurir',
            'courier_service' => 'layanan kurir',
            'tracking_number' => 'nomor resi',
        ]);

        try {
            $order = $service->shipOrder(
                $this->orderId,
                $validated['courier'],
                $validated['courier_service'] ?? null,
                $validated['tracking_number'],
            );

            $this->onStatusChanged($order, "Nomor resi pesanan #{$order->code} disimpan dan status diubah menjadi Dikirim.");
        } catch (InvalidStatusTransition|InvalidArgumentException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        }
    }

    public function markCompleted(AdminOrderService $service): void
    {
        try {
            $order = $service->markCompleted($this->orderId);
            $this->onStatusChanged($order, "Pesanan #{$order->code} ditandai selesai.");
        } catch (InvalidStatusTransition $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        }
    }

    public function cancelOrder(AdminOrderService $service): void
    {
        $validated = $this->validate([
            'cancel_reason' => ['nullable', 'string', 'max:500'],
        ], [], [
            'cancel_reason' => 'alasan pembatalan',
        ]);

        try {
            $order = $service->cancelOrder($this->orderId, $validated['cancel_reason'] ?? null);
            $this->showCancelForm = false;
            $this->cancel_reason = '';
            $this->onStatusChanged($order, "Pesanan #{$order->code} dibatalkan.");
        } catch (InvalidStatusTransition $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        }
    }

    public function render(AdminOrderService $service, PaymentService $payments)
    {
        $order = Order::query()
            ->with(['items.product', 'payments' => fn ($query) => $query->latest('id')])
            ->findOrFail($this->orderId);

        $activePayment = $payments->activePaymentFor($order);
        $canVerifyPayment = $activePayment !== null && in_array($activePayment->status, [
            PaymentStatus::Pending,
            PaymentStatus::MenungguVerifikasi,
        ], true);

        $resultPhotoUrl = null;
        if ($this->resultPhoto !== null && ! $this->getErrorBag()->has('resultPhoto')) {
            $resultPhotoUrl = $this->resultPhoto->temporaryUrl();
        } elseif ($order->result_photo_path) {
            $resultPhotoUrl = Storage::disk('public')->url($order->result_photo_path);
        }

        return view('admin.orders.show', [
            'order' => $order,
            'activePayment' => $activePayment,
            'canVerifyPayment' => $canVerifyPayment,
            'timeline' => $this->buildTimeline($order),
            'resultPhotoUrl' => $resultPhotoUrl,
            'waUpdateUrl' => $service->whatsappUpdateUrl($order),
            'waUpdateMessage' => $service->whatsappUpdateMessage($order),
        ]);
    }

    private function onStatusChanged(Order $order, string $toastMessage): void
    {
        $this->statusJustChanged = true;
        $this->syncFormFields($order);
        $this->dispatch('toast', message: $toastMessage);
    }

    private function syncFormFields(Order $order): void
    {
        $this->actual_weight_gram = $order->actual_weight_gram !== null ? (string) $order->actual_weight_gram : '';
        $this->shipping_cost = $order->shipping_cost !== null ? (string) $order->shipping_cost : '';
        $this->courier = (string) ($order->courier ?? '');
        $this->courier_service = (string) ($order->courier_service ?? '');
        $this->tracking_number = (string) ($order->tracking_number ?? '');
    }

    /**
     * @return list<array{status: OrderStatus, label: string, state: string}>
     */
    private function buildTimeline(Order $order): array
    {
        $flow = $order->type === ProductType::Ready
            ? [
                OrderStatus::MenungguPembayaran,
                OrderStatus::Lunas,
                OrderStatus::Dikemas,
                OrderStatus::Dikirim,
                OrderStatus::Selesai,
            ]
            : [
                OrderStatus::MenungguDp,
                OrderStatus::DpDibayar,
                OrderStatus::Diproduksi,
                OrderStatus::FotoHasilDikirim,
                OrderStatus::MenungguPelunasan,
                OrderStatus::Lunas,
                OrderStatus::Dikemas,
                OrderStatus::Dikirim,
                OrderStatus::Selesai,
            ];

        $currentIndex = array_search($order->status, $flow, true);
        $isCancelledOrExpired = in_array($order->status, [OrderStatus::Dibatalkan, OrderStatus::Kedaluwarsa], true);

        return array_map(function (OrderStatus $step, int $index) use ($currentIndex, $isCancelledOrExpired): array {
            $state = 'upcoming';

            if (! $isCancelledOrExpired && $currentIndex !== false) {
                if ($index < $currentIndex) {
                    $state = 'done';
                } elseif ($index === $currentIndex) {
                    $state = 'active';
                }
            }

            return [
                'status' => $step,
                'label' => $step->label(),
                'state' => $state,
            ];
        }, $flow, array_keys($flow));
    }
}
