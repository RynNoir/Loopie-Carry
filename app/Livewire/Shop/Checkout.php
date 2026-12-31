<?php

namespace App\Livewire\Shop;

use App\Enums\ProductType;
use App\Livewire\Shop\Concerns\HandlesSavedAddresses;
use App\Services\AddressService;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\PricingService;
use App\Services\ShippingService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\URL;
use InvalidArgumentException;
use Livewire\Component;

class Checkout extends Component
{
    use HandlesSavedAddresses;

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

    public function mount(CartService $cart, AddressService $addresses, ShippingService $shipping): void
    {
        $summary = $cart->summary();

        if ($summary['total_qty'] === 0) {
            session()->flash('toast', ['message' => 'Keranjangmu masih kosong.', 'type' => 'error']);
            $this->redirectRoute('cart');

            return;
        }

        if ($summary['is_mixed'] && $summary['checkout_type'] === null) {
            session()->flash('toast', ['message' => 'Pilih jenis pesanan yang ingin di-checkout dulu di keranjang.', 'type' => 'error']);
            $this->redirectRoute('cart');

            return;
        }

        $items = $cart->itemsForCheckout($summary['checkout_type']);
        if ($items->isEmpty() || $items->contains('stock_exceeded', true)) {
            session()->flash('toast', ['message' => 'Periksa kembali item dan stok di keranjangmu.', 'type' => 'error']);
            $this->redirectRoute('cart');

            return;
        }

        if ($user = auth()->user()) {
            $this->guestName = (string) ($user->name ?? '');
            $this->guestPhone = (string) ($user->phone ?? '');
            $this->guestEmail = (string) ($user->email ?? '');
            $this->initializeSavedAddress($addresses, $shipping);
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

    public function selectDestination(int $index, CartService $cart, ShippingService $shipping): void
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

        $this->refreshShipping($cart, $shipping);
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

    public function placeOrder(CartService $cart, OrderService $orderService, AddressService $addresses): void
    {
        $summary = $cart->summary();
        $checkoutType = $summary['checkout_type'];

        if ($summary['total_qty'] === 0 || $checkoutType === null) {
            $this->dispatch('toast', message: 'Keranjangmu kosong atau jenis pesanan belum dipilih.', type: 'error');
            $this->redirectRoute('cart');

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
        ];

        if (! $this->shippingFallback) {
            $rules['selectedShippingKey'] = ['required', 'string'];
        }

        if ($checkoutType->usesDownPayment()) {
            $rules['agreedPolicy'] = ['accepted'];
        }

        $messages = [
            'guestName.required' => 'Nama lengkap wajib diisi.',
            'guestPhone.required' => 'Nomor WhatsApp / HP wajib diisi.',
            'guestPhone.regex' => 'Format nomor HP tidak valid (9–20 digit).',
            'guestEmail.email' => 'Format email tidak valid.',
            'destinationId.required' => 'Pilih kecamatan atau kota tujuan terlebih dahulu.',
            'address.required' => 'Alamat lengkap wajib diisi.',
            'address.min' => 'Tulis alamat lengkap minimal 8 karakter.',
            'selectedShippingKey.required' => 'Pilih layanan pengiriman terlebih dahulu.',
            'agreedPolicy.accepted' => 'Centang persetujuan Kebijakan Pre-order untuk melanjutkan.',
        ];

        $this->validate($rules, $messages);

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
            $order = $orderService->createFromCart([
                'user_id' => auth()->id(),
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
            ], $checkoutType);
        } catch (InvalidArgumentException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');

            return;
        }

        $this->persistNewAddressIfRequested($addresses);

        $this->dispatch('cart-updated', count: $cart->totalQty());

        $signedUrl = URL::signedRoute('checkout.success', ['order' => $order->code]);
        $this->redirect($signedUrl, navigate: false);
    }

    protected function refreshShippingQuote(ShippingService $shipping): void
    {
        $this->refreshShipping(app(CartService::class), $shipping);
    }

    private function refreshShipping(CartService $cart, ShippingService $shipping): void
    {
        if ($this->destinationId === '') {
            return;
        }

        $checkoutItems = $cart->itemsForCheckout();
        if ($checkoutItems->isEmpty()) {
            return;
        }

        $weightGram = $shipping->calculateWeight(
            $checkoutItems->map(fn (array $item) => [
                'product' => $item['product'],
                'qty' => $item['qty'],
            ])->all()
        );

        $quote = $shipping->cost($this->destinationId, $weightGram);

        $this->shippingFallback = $quote['fallback'];
        $this->shippingMessage = $quote['fallback']
            ? 'Ongkir belum bisa dihitung. Tenang, admin akan mengonfirmasinya.'
            : '';
        $this->shippingServices = $quote['services'];
        $this->selectedShippingKey = '';

        if (! $this->shippingFallback && $this->shippingServices !== []) {
            $first = $this->shippingServices[0];
            $this->selectedShippingKey = $this->serviceKey($first);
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

    public function render(CartService $cart, PricingService $pricing, AddressService $addresses): View
    {
        $summary = $cart->summary();
        $checkoutType = $summary['checkout_type'] ?? ProductType::Ready;
        $checkoutItems = $cart->itemsForCheckout($checkoutType);
        $subtotal = (int) $checkoutItems->sum('line_total');
        $totalQty = (int) $checkoutItems->sum('qty');
        $isPreorder = $checkoutType->usesDownPayment();
        $dpPercent = $summary['dp_percent'];
        $dpAmount = $isPreorder ? $pricing->downPayment($subtotal) : 0;

        $selectedService = $this->findSelectedService();
        $shippingCost = (! $this->shippingFallback && $selectedService !== null)
            ? (int) $selectedService['cost']
            : null;

        $totalOrder = $subtotal + ($shippingCost ?? 0);
        $payNow = $isPreorder ? $dpAmount : $totalOrder;
        $remainingLater = $isPreorder ? max(0, $subtotal - $dpAmount) + ($shippingCost ?? 0) : 0;

        $activeStep = match (true) {
            $this->destinationId === '' || trim($this->address) === '' => 1,
            ! $this->shippingFallback && $selectedService === null => 2,
            default => 3,
        };

        return view('shop.checkout', [
            'checkoutType' => $checkoutType,
            'checkoutItems' => $checkoutItems,
            'totalQty' => $totalQty,
            'subtotal' => $subtotal,
            'isPreorder' => $isPreorder,
            'dpPercent' => $dpPercent,
            'dpAmount' => $dpAmount,
            'selectedService' => $selectedService,
            'shippingCost' => $shippingCost,
            'totalOrder' => $totalOrder,
            'payNow' => $payNow,
            'remainingLater' => $remainingLater,
            'activeStep' => $activeStep,
            'policyHours' => (int) setting('dp_expiry_hours', 24),
            'savedAddresses' => $this->userSavedAddresses($addresses),
        ])->layout('layouts::shop', [
            'title' => 'Checkout',
            'description' => 'Lengkapi alamat pengiriman dan pilih kurir untuk menyelesaikan pesanan Loopie Carry Anda.',
            'back' => route('cart'),
            'hideBottomNav' => true,
        ]);
    }
}
