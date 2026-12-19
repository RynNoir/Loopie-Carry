<?php

namespace App\Livewire\Admin;

use App\Enums\OrderStatus;
use App\Enums\ProductType;
use App\Models\Order;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::admin', ['title' => 'Pesanan'])]
class OrdersIndex extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $type = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status', 'type'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'status', 'type');
        $this->resetPage();
    }

    public function render()
    {
        $search = trim($this->search);

        $orders = Order::query()
            ->with(['items', 'payments' => fn ($query) => $query->latest('id')])
            ->when($search !== '', function ($query) use ($search): void {
                $clean = ltrim($search, '#');
                $query->where(function ($sub) use ($clean): void {
                    $sub->whereLike('code', '%'.$clean.'%')
                        ->orWhereLike('guest_name', '%'.$clean.'%')
                        ->orWhereLike('guest_phone', '%'.$clean.'%');
                });
            })
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
            ->when($this->type !== '', fn ($query) => $query->where('type', $this->type))
            ->latest('created_at')
            ->latest('id')
            ->paginate(12);

        return view('admin.orders.index', [
            'orders' => $orders,
            'statuses' => OrderStatus::cases(),
            'types' => ProductType::cases(),
            'filtered' => $search !== '' || $this->status !== '' || $this->type !== '',
        ]);
    }
}
