<?php

namespace App\Livewire\Admin;

use App\Enums\OrderStatus;
use App\Exceptions\InvalidStatusTransition;
use App\Models\Order;
use App\Services\AdminOrderService;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::admin', ['title' => 'Pengiriman & Resi'])]
class ShipmentsIndex extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    /** "", "lunas", "dikemas", "dikirim", "selesai" */
    #[Url(except: '')]
    public string $stage = '';

    public ?int $shippingOrderId = null;

    public string $courier = '';

    public string $courier_service = '';

    public string $tracking_number = '';

    public ?int $lastUpdatedOrderId = null;

    public ?string $waUpdateUrl = null;

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'stage'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'stage');
        $this->resetPage();
    }

    public function openShipForm(int $orderId): void
    {
        $order = Order::query()->findOrFail($orderId);

        $this->shippingOrderId = $order->id;
        $this->courier = (string) ($order->courier ?? '');
        $this->courier_service = (string) ($order->courier_service ?? '');
        $this->tracking_number = (string) ($order->tracking_number ?? '');
        $this->resetErrorBag();
    }

    public function closeShipForm(): void
    {
        $this->reset('shippingOrderId', 'courier', 'courier_service', 'tracking_number');
        $this->resetErrorBag();
    }

    public function markPacked(int $orderId, AdminOrderService $service): void
    {
        try {
            $order = $service->markPacked($orderId);
            $this->lastUpdatedOrderId = $order->id;
            $this->waUpdateUrl = $service->whatsappUpdateUrl($order);
            $this->dispatch('toast', message: "Pesanan #{$order->code} ditandai sedang dikemas.");
        } catch (InvalidStatusTransition $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        }
    }

    public function submitShipment(AdminOrderService $service): void
    {
        if (! $this->shippingOrderId) {
            return;
        }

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
                $this->shippingOrderId,
                $validated['courier'],
                $validated['courier_service'] ?? null,
                $validated['tracking_number'],
            );

            $this->lastUpdatedOrderId = $order->id;
            $this->waUpdateUrl = $service->whatsappUpdateUrl($order);
            $this->closeShipForm();
            $this->dispatch('toast', message: "Resi pesanan #{$order->code} disimpan dan status diubah menjadi Dikirim.");
        } catch (InvalidStatusTransition|InvalidArgumentException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        }
    }

    public function markCompleted(int $orderId, AdminOrderService $service): void
    {
        try {
            $order = $service->markCompleted($orderId);
            $this->lastUpdatedOrderId = $order->id;
            $this->waUpdateUrl = $service->whatsappUpdateUrl($order);
            $this->dispatch('toast', message: "Pesanan #{$order->code} ditandai selesai.");
        } catch (InvalidStatusTransition $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        }
    }

    public function render()
    {
        $search = trim($this->search);
        $allowedStages = [
            OrderStatus::Lunas->value,
            OrderStatus::Dikemas->value,
            OrderStatus::Dikirim->value,
            OrderStatus::Selesai->value,
        ];

        $orders = Order::query()
            ->with('items')
            ->whereIn('status', in_array($this->stage, $allowedStages, true) ? [$this->stage] : $allowedStages)
            ->when($search !== '', function ($query) use ($search): void {
                $clean = ltrim($search, '#');
                $query->where(function ($sub) use ($clean): void {
                    $sub->whereLike('code', '%'.$clean.'%')
                        ->orWhereLike('guest_name', '%'.$clean.'%')
                        ->orWhereLike('tracking_number', '%'.$clean.'%');
                });
            })
            ->latest('updated_at')
            ->latest('id')
            ->paginate(12);

        $lastOrder = $this->lastUpdatedOrderId ? Order::query()->find($this->lastUpdatedOrderId) : null;

        return view('admin.shipments.index', [
            'orders' => $orders,
            'filtered' => $search !== '' || $this->stage !== '',
            'lastOrder' => $lastOrder,
        ]);
    }
}
