<?php

namespace App\Livewire\Admin;

use App\Enums\PaymentKind;
use App\Enums\PaymentStatus;
use App\Exceptions\InvalidStatusTransition;
use App\Models\Payment;
use App\Services\PaymentService;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::admin', ['title' => 'Pembayaran'])]
class PaymentsIndex extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $kind = '';

    public ?int $rejectingPaymentId = null;

    public string $rejectReason = '';

    public ?int $previewPaymentId = null;

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status', 'kind'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'status', 'kind');
        $this->resetPage();
    }

    public function approve(int $paymentId, PaymentService $payments): void
    {
        try {
            $payment = $payments->approve($paymentId);
            if ($this->rejectingPaymentId === $paymentId) {
                $this->closeRejectForm();
            }
            $this->dispatch('toast', message: "Pembayaran #{$payment->order->code} diterima ({$payment->order->status->label()}).");
        } catch (InvalidStatusTransition|InvalidArgumentException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        }
    }

    public function openRejectForm(int $paymentId): void
    {
        $this->rejectingPaymentId = $paymentId;
        $this->rejectReason = '';
        $this->resetErrorBag();
    }

    public function closeRejectForm(): void
    {
        $this->reset('rejectingPaymentId', 'rejectReason');
        $this->resetErrorBag();
    }

    public function submitReject(PaymentService $payments): void
    {
        if (! $this->rejectingPaymentId) {
            return;
        }

        $validated = $this->validate([
            'rejectReason' => ['required', 'string', 'max:255'],
        ], [], [
            'rejectReason' => 'alasan penolakan',
        ]);

        try {
            $payment = $payments->reject($this->rejectingPaymentId, $validated['rejectReason']);
            $this->closeRejectForm();
            $this->dispatch('toast', message: "Bukti pembayaran #{$payment->order->code} ditolak.");
        } catch (InvalidStatusTransition|InvalidArgumentException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        }
    }

    public function togglePreview(int $paymentId): void
    {
        $this->previewPaymentId = $this->previewPaymentId === $paymentId ? null : $paymentId;
    }

    public function render()
    {
        $search = trim($this->search);

        $payments = Payment::query()
            ->with('order')
            ->when($search !== '', function ($query) use ($search): void {
                $clean = ltrim($search, '#');
                $query->whereHas('order', function ($orderQuery) use ($clean): void {
                    $orderQuery->whereLike('code', '%'.$clean.'%')
                        ->orWhereLike('guest_name', '%'.$clean.'%');
                });
            })
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
            ->when($this->kind !== '', fn ($query) => $query->where('kind', $this->kind))
            ->orderByRaw('CASE WHEN status = ? THEN 0 WHEN status = ? THEN 1 ELSE 2 END', [
                PaymentStatus::MenungguVerifikasi->value,
                PaymentStatus::Pending->value,
            ])
            ->latest('id')
            ->paginate(12);

        $pendingVerificationCount = Payment::query()
            ->where('status', PaymentStatus::MenungguVerifikasi)
            ->count();

        return view('admin.payments.index', [
            'payments' => $payments,
            'statuses' => PaymentStatus::cases(),
            'kinds' => PaymentKind::cases(),
            'pendingVerificationCount' => $pendingVerificationCount,
            'filtered' => $search !== '' || $this->status !== '' || $this->kind !== '',
        ]);
    }
}
