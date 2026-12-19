<?php

namespace App\Livewire\Admin;

use App\Enums\CustomRequestStatus;
use App\Exceptions\InvalidStatusTransition;
use App\Models\CustomRequest;
use App\Services\CustomRequestService;
use App\Services\PricingService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::admin', ['title' => 'Detail Request Custom'])]
class CustomRequestDetail extends Component
{
    public CustomRequest $customRequest;

    public string $offeredPrice = '';

    public string $offeredWeightGram = '';

    public string $adminNote = '';

    public string $rejectReason = '';

    public function mount(CustomRequest $customRequest): void
    {
        $this->customRequest = $customRequest->load(['category', 'images', 'order']);
        $this->offeredPrice = $this->customRequest->offered_price ? (string) $this->customRequest->offered_price : '';
        $this->offeredWeightGram = $this->customRequest->offered_weight_gram ? (string) $this->customRequest->offered_weight_gram : '';
        $this->adminNote = (string) ($this->customRequest->admin_note ?? '');
    }

    public function markInReview(CustomRequestService $service): void
    {
        try {
            $this->customRequest = $service->markInReview($this->customRequest->id);
            $this->dispatch('toast', message: 'Status diubah menjadi Ditinjau.');
        } catch (InvalidStatusTransition $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        }
    }

    public function sendOffer(CustomRequestService $service): void
    {
        $validated = $this->validate([
            'offeredPrice' => ['required', 'integer', 'min:1000', 'max:100000000'],
            'offeredWeightGram' => ['required', 'integer', 'min:1', 'max:100000'],
            'adminNote' => ['nullable', 'string', 'max:1000'],
        ], [
            'offeredPrice.required' => 'Harga penawaran wajib diisi.',
            'offeredPrice.min' => 'Harga penawaran minimal Rp1.000.',
            'offeredWeightGram.required' => 'Estimasi berat wajib diisi (untuk hitung ongkir).',
            'offeredWeightGram.min' => 'Estimasi berat minimal 1 gram.',
        ]);

        try {
            $this->customRequest = $service->sendOffer(
                $this->customRequest->id,
                (int) $validated['offeredPrice'],
                (int) $validated['offeredWeightGram'],
                $validated['adminNote'] ?? null,
            );
            $this->dispatch('toast', message: 'Penawaran berhasil dikirim!');
        } catch (InvalidStatusTransition $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        }
    }

    public function reject(CustomRequestService $service): void
    {
        $validated = $this->validate([
            'rejectReason' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'rejectReason.required' => 'Tuliskan alasan penolakan untuk pembeli.',
        ]);

        try {
            $this->customRequest = $service->reject($this->customRequest->id, $validated['rejectReason']);
            $this->dispatch('toast', message: 'Request custom ditolak.');
        } catch (InvalidStatusTransition $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        }
    }

    public function cancel(CustomRequestService $service): void
    {
        try {
            $this->customRequest = $service->cancel($this->customRequest->id);
            $this->dispatch('toast', message: 'Request custom dibatalkan.');
        } catch (InvalidStatusTransition $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        }
    }

    public function render(CustomRequestService $service, PricingService $pricing): View
    {
        $req = $this->customRequest->fresh(['category', 'images', 'order']);
        $canOffer = in_array($req->status, [CustomRequestStatus::Diajukan, CustomRequestStatus::Ditinjau], true);
        $canCancel = $req->status->canTransitionTo(CustomRequestStatus::Dibatalkan);

        return view('admin.custom-requests.show', [
            'customReq' => $req,
            'canOffer' => $canOffer,
            'canCancel' => $canCancel,
            'offerUrl' => $service->signedOfferUrl($req),
            'buyerWaUrl' => $service->buyerWhatsappUrl($req),
            'dpAmount' => $req->offered_price ? $pricing->downPayment($req->offered_price) : null,
            'dpPercent' => (int) setting('dp_percent', 50),
        ]);
    }
}
