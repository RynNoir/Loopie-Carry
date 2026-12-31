<?php

namespace App\Livewire\Shop\Account;

use App\Models\Order;
use App\Services\OrderTrackingService;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class OrderDetail extends Component
{
    public Order $order;

    public function mount(Order $order): void
    {
        abort_unless((int) $order->user_id === (int) auth()->id(), 403);

        $this->order = $order;
    }

    public function render(OrderTrackingService $tracking): View
    {
        $freshOrder = Order::query()
            ->with(['items', 'payments' => fn ($query) => $query->latest('id')])
            ->where('user_id', auth()->id())
            ->findOrFail($this->order->id);

        return view('shop.account.order-detail', [
            'order' => $freshOrder,
            'presented' => $tracking->present($freshOrder),
        ])->layout('layouts::shop', [
            'title' => "Pesanan #{$freshOrder->code}",
            'back' => route('account.orders'),
        ]);
    }
}
