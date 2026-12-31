<?php

namespace App\Livewire\Shop\Account;

use App\Models\CustomRequest;
use App\Services\CustomRequestService;
use App\Services\PricingService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::shop', [
    'title' => 'Request Custom Saya',
    'description' => 'Pantau pengajuan dan penawaran pesanan custom Anda di Loopie Carry.',
])]
class CustomRequestsIndex extends Component
{
    use WithPagination;

    public function render(CustomRequestService $service, PricingService $pricing): View
    {
        $requests = CustomRequest::query()
            ->with(['category', 'order'])
            ->where('user_id', auth()->id())
            ->latest('id')
            ->paginate(10);

        $requests->getCollection()->transform(function (CustomRequest $req) use ($service, $pricing): CustomRequest {
            $req->setAttribute('offer_url', $service->signedOfferUrl($req));
            $req->setAttribute('dp_amount', $req->offered_price ? $pricing->downPayment($req->offered_price) : null);

            return $req;
        });

        return view('shop.account.custom-requests', [
            'requests' => $requests,
            'dpPercent' => (int) setting('dp_percent', 50),
        ]);
    }
}
