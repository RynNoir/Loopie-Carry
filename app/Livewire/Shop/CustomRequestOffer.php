<?php

namespace App\Livewire\Shop;

use App\Enums\CustomRequestStatus;
use App\Livewire\Shop\Concerns\HandlesSavedAddresses;
use App\Models\CustomRequest;
use App\Services\AddressService;
use App\Services\CustomRequestService;
use App\Services\OrderService;
use App\Services\PricingService;
use App\Services\ShippingService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\URL;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::shop', [
    'title' => 'Detail & Penawaran Custom',
    'description' => 'Lihat status request custom dan setujui penawaran harga dari Loopie Carry.',
])]
class CustomRequestOffer extends Component
{
    use HandlesSavedAddresses;

    public CustomRequest $customRequest;

    public bool $showCheckout = false;

    public string $guestName = '';

    public string $guestPhone = '';

    public string $guestEmail = '';

    public string $address = '';

    public string $postalCode = '';

    public string $notes = '';

    public string $destinationSearch = '';

    public string $destinationId = '';

    public string $destinationLabel = '';

    /** @var list<array{id: string, label: string, subdistrict_name: string, district_name: string, city_name: string, province_name: string, zip_code: string}> */
    public array $destinationResults = [];

    public bool $destinationSearched = false;

    /** @var list<array{courier: string, courier_name: string, service: string, description: string, cost: int, etd: string}> */
    public array $shippingServices = [];

    public bool $shippingFallback = false;

    public string $shippingMessage = '';

    public string $selectedShippingKey = '';

    public bool $agreedPolicy = false;

    public function mount(CustomRequest $customRequest, AddressService $addresses, ShippingService $shipping): void
    {
        $this->customRequest = $customRequest->load(['category', 'images', 'order']);
        $this->guestName = (string) $this->customRequest->guest_name;
        $this->guestPhone = (string) $this->customRequest->phone;

        if ($user = auth()->user()) {
            $this->guestEmail = (string) ($user->email ?? '');
            $this->initializeSavedAddress($addresses, $shipping);
        }
    }

    public function startCheckout(): void
    {
        if ($this->customRequest->status !== CustomRequestStatus::PenawaranDikirim) {
            return;
        }

        $this->showCheckout = true;
    }

    public function cancelRequest(CustomRequestService $service): void
    {
        try {
            $this->customRequest = $service->cancel($this->customRequest->id);
            $this->showCheckout = false;
            $this->dispatch('toast', message: 'Request custom dibatalkan.');
        } catch (InvalidArgumentException|\Throwable) {
            $this->dispatch('toast', message: 'Request ini tidak bisa dibatalkan pada status saat ini.', type: 'error');
        }
    }

    public function updatedDestinationSearch(ShippingService $shipping): void
    {
        $query = trim($this->destinationSearch);

        if (mb_strlen($query) < 2) {
            $this->destinationResults = [];
            $this->destinationSearched = false;

            return;
        }

        $this->destinationResults = $shipping->searchDestination($query, 8);
        $this->destinationSearched = true;
    }

    public function selectDestination(int $index, ShippingService $shipping): void
    {
        $selected = $this->destinationResults[$index] ?? null;
        if (! is_array($selected)) {
            return;
        }

        $this->destinationId = trim((string) ($selected['id'] ?? ''));
        $this->destinationLabel = trim((string) ($selected['label'] ?? ''));

        if ($this->postalCode === '' && ! empty($selected['zip_code'])) {
            $this->postalCode = (string) $selected['zip_code'];
        }

        $this->destinationSearch = '';
        $this->destinationResults = [];
        $this->destinationSearched = false;
        $this->resetErrorBag('destinationId');

        $this->refreshShipping($shipping);
    }

    public function clearDestination(): void
    {
        $this->destinationId = '';
        $this->destinationLabel = '';
        $this->shippingServices = [];
        $this->shippingFallback = false;
        $this->shippingMessage = '';
        $this->selectedShippingKey = '';
    }

    public function selectShipping(string $key): void
    {
        $this->selectedShippingKey = $key;
        $this->resetErrorBag('selectedShippingKey');
    }

    public function approveAndCheckout(OrderService $orderService, AddressService $addresses): void
    {
        $this->customRequest->refresh();

        if ($this->customRequest->status !== CustomRequestStatus::PenawaranDikirim) {
            $this->dispatch('toast', message: 'Penawaran ini sudah tidak aktif.', type: 'error');

            return;
        }

        $this->guestName = trim($this->guestName);
        $this->guestPhone = trim($this->guestPhone);
        $this->guestEmail = trim($this->guestEmail);
        $this->address = trim($this->address);
        $this->postalCode = trim($this->postalCode);
        $this->notes = trim($this->notes);

        $rules = [
            'guestName' => ['required', 'string', 'min:2', 'max:100'],
            'guestPhone' => ['required', 'string', 'regex:/^[0-9+\-\s]{9,20}$/'],
            'guestEmail' => ['nullable', 'email', 'max:150'],
            'destinationId' => ['required', 'string', 'max:50'],
            'destinationLabel' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'min:8', 'max:500'],
            'postalCode' => ['nullable', 'string', 'max:10'],
            'notes' => ['nullable', 'string', 'max:500'],
            'agreedPolicy' => ['accepted'],
        ];

        if (! $this->shippingFallback) {
            $rules['selectedShippingKey'] = ['required', 'string'];
        }

        $this->validate($rules, [
            'guestName.required' => 'Nama penerima wajib diisi.',
            'guestPhone.required' => 'Nomor WhatsApp / HP wajib diisi.',
            'guestPhone.regex' => 'Format nomor HP tidak valid (9–20 digit).',
            'guestEmail.email' => 'Format email tidak valid.',
            'destinationId.required' => 'Pilih kecamatan atau kota tujuan terlebih dahulu.',
            'address.required' => 'Alamat lengkap wajib diisi.',
            'address.min' => 'Tulis alamat lengkap minimal 8 karakter.',
            'selectedShippingKey.required' => 'Pilih layanan pengiriman terlebih dahulu.',
            'agreedPolicy.accepted' => 'Centang persetujuan Kebijakan Pre-order untuk melanjutkan.',
        ]);

        $courier = null;
        $courierService = null;

        if (! $this->shippingFallback) {
            $selected = $this->findSelectedService();
            if ($selected === null) {
                $this->addError('selectedShippingKey', 'Pilih ulang layanan pengiriman yang tersedia.');

                return;
            }
            $courier = $selected['courier'];
            $courierService = $selected['service'];
        }

        try {
            $order = $orderService->createFromCustomRequest($this->customRequest, [
                'user_id' => $this->customRequest->user_id ?? auth()->id(),
                'guest_name' => $this->guestName,
                'guest_phone' => $this->guestPhone,
                'guest_email' => $this->guestEmail !== '' ? $this->guestEmail : null,
                'address' => $this->address,
                'destination_id' => $this->destinationId,
                'destination_label' => $this->destinationLabel,
                'postal_code' => $this->postalCode !== '' ? $this->postalCode : null,
                'courier' => $courier,
                'courier_service' => $courierService,
                'notes' => $this->notes !== '' ? $this->notes : null,
                'agreed_policy' => $this->agreedPolicy,
            ]);
        } catch (InvalidArgumentException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');

            return;
        }

        $this->persistNewAddressIfRequested($addresses);

        $this->redirect(URL::signedRoute('checkout.success', ['order' => $order->code]), navigate: false);
    }

    protected function refreshShippingQuote(ShippingService $shipping): void
    {
        $this->refreshShipping($shipping);
    }

    private function refreshShipping(ShippingService $shipping): void
    {
        if ($this->destinationId === '') {
            return;
        }

        $offeredWeight = max(1, (int) ($this->customRequest->offered_weight_gram ?? 0));
        $billableWeight = $shipping->calculateWeight([
            ['weight_gram' => $offeredWeight, 'qty' => 1],
        ]);

        $quote = $shipping->cost($this->destinationId, $billableWeight);

        $this->shippingFallback = $quote['fallback'];
        $this->shippingMessage = $quote['fallback']
            ? 'Ongkir belum bisa dihitung. Tenang, admin akan mengonfirmasinya.'
            : '';
        $this->shippingServices = $quote['services'];
        $this->selectedShippingKey = '';

        if (! $this->shippingFallback && $this->shippingServices !== []) {
            $this->selectedShippingKey = $this->serviceKey($this->shippingServices[0]);
        }
    }

    /**
     * @return ?array{courier: string, courier_name: string, service: string, description: string, cost: int, etd: string}
     */
    private function findSelectedService(): ?array
    {
        foreach ($this->shippingServices as $service) {
            if ($this->serviceKey($service) === $this->selectedShippingKey) {
                return $service;
            }
        }

        return null;
    }

    /**
     * @param  array{courier: string, service: string}  $service
     */
    public function serviceKey(array $service): string
    {
        return strtolower($service['courier']).'|'.$service['service'];
    }

    public function render(PricingService $pricing, AddressService $addresses): View
    {
        $request = $this->customRequest->fresh(['category', 'images', 'order']);
        $offeredPrice = (int) ($request->offered_price ?? 0);
        $dpPercent = (int) setting('dp_percent', 50);
        $dpAmount = $offeredPrice > 0 ? $pricing->downPayment($offeredPrice) : 0;

        $selectedService = $this->findSelectedService();
        $shippingCost = (! $this->shippingFallback && $selectedService !== null)
            ? (int) $selectedService['cost']
            : null;
        $remainingLater = $offeredPrice > 0 ? max(0, $offeredPrice - $dpAmount) + ($shippingCost ?? 0) : 0;

        $orderSuccessUrl = $request->order
            ? URL::signedRoute('checkout.success', ['order' => $request->order->code])
            : null;

        return view('shop.custom-offer', [
            'customReq' => $request,
            'dpPercent' => $dpPercent,
            'dpAmount' => $dpAmount,
            'selectedService' => $selectedService,
            'shippingCost' => $shippingCost,
            'remainingLater' => $remainingLater,
            'orderSuccessUrl' => $orderSuccessUrl,
            'savedAddresses' => $this->userSavedAddresses($addresses),
        ])->layout('layouts::shop', [
            'title' => "Request #REQ-{$request->id}",
            'back' => route('custom'),
            'hideBottomNav' => $this->showCheckout,
        ]);
    }
}
