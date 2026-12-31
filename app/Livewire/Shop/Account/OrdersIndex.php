<?php

namespace App\Livewire\Shop\Account;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\OrderTrackingService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::shop', [
    'title' => 'Pesanan Saya',
    'description' => 'Riwayat pesanan dan status pembayaran Anda di Loopie Carry.',
])]
class OrdersIndex extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $status = '';

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function resetFilter(): void
    {
        $this->reset('status');
        $this->resetPage();
    }

    public function render(OrderTrackingService $tracking): View
    {
        $orders = Order::query()
            ->with(['items', 'payments' => fn ($query) => $query->latest('id')])
            ->where('user_id', auth()->id())
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
            ->latest('created_at')
            ->latest('id')
            ->paginate(10);

        $orders->getCollection()->transform(function (Order $order) use ($tracking): Order {
            $presented = $tracking->present($order);
            $order->setAttribute('can_pay_now', $presented['can_pay']);
            $order->setAttribute('pay_button_label', $presented['pay_button_label']);

            return $order;
        });

        return view('shop.account.orders', [
            'orders' => $orders,
            'statuses' => OrderStatus::cases(),
        ]);
    }
}
