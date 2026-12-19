<?php

namespace App\Livewire\Admin;

use App\Enums\CustomRequestStatus;
use App\Models\CustomRequest;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::admin', ['title' => 'Request Custom'])]
class CustomRequestsIndex extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'status');
        $this->resetPage();
    }

    public function render(): View
    {
        $search = trim($this->search);

        $requests = CustomRequest::query()
            ->with(['category', 'order'])
            ->when($search !== '', function ($query) use ($search): void {
                $cleanId = ltrim(str_ireplace('#REQ-', '', $search), '#');
                $query->where(function ($sub) use ($search, $cleanId): void {
                    if (ctype_digit($cleanId)) {
                        $sub->orWhere('id', (int) $cleanId);
                    }
                    $sub->orWhereLike('guest_name', '%'.$search.'%')
                        ->orWhereLike('phone', '%'.$search.'%')
                        ->orWhereLike('description', '%'.$search.'%');
                });
            })
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
            ->latest('id')
            ->paginate(12);

        return view('admin.custom-requests.index', [
            'requests' => $requests,
            'statuses' => CustomRequestStatus::cases(),
            'filtered' => $search !== '' || $this->status !== '',
        ]);
    }
}
