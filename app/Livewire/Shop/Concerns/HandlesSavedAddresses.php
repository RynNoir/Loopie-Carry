<?php

namespace App\Livewire\Shop\Concerns;

use App\Models\Address;
use App\Services\AddressService;
use App\Services\ShippingService;
use Illuminate\Support\Collection;

trait HandlesSavedAddresses
{
    public ?int $selectedAddressId = null;

    public bool $saveNewAddress = false;

    protected function initializeSavedAddress(AddressService $addresses, ShippingService $shipping): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }

        $default = $addresses->defaultForUser($user);
        if ($default) {
            $this->applySavedAddress($default->id, $addresses, $shipping);
        }
    }

    public function useSavedAddress(int $addressId, AddressService $addresses, ShippingService $shipping): void
    {
        $this->applySavedAddress($addressId, $addresses, $shipping);
    }

    public function useNewAddress(): void
    {
        $this->selectedAddressId = null;
        $this->address = '';
        $this->postalCode = '';
        $this->clearDestination();

        if ($user = auth()->user()) {
            $this->guestName = (string) ($user->name ?? '');
            $this->guestPhone = (string) ($user->phone ?? '');
        }
    }

    protected function applySavedAddress(int $addressId, AddressService $addresses, ShippingService $shipping): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }

        $saved = $addresses->listForUser($user)->firstWhere('id', $addressId);
        if (! $saved) {
            return;
        }

        $this->selectedAddressId = $saved->id;
        $this->saveNewAddress = false;
        $this->guestName = (string) $saved->recipient;
        $this->guestPhone = (string) $saved->phone;
        $this->address = (string) $saved->address;
        $this->postalCode = (string) ($saved->postal_code ?? '');
        $this->destinationId = (string) ($saved->destination_id ?? '');
        $this->destinationLabel = (string) ($saved->destination_label ?? '');
        $this->destinationSearch = '';
        $this->destinationResults = [];
        $this->destinationSearched = false;
        $this->resetErrorBag(['guestName', 'guestPhone', 'address', 'destinationId']);

        if ($this->destinationId !== '') {
            $this->refreshShippingQuote($shipping);
        }
    }

    protected function persistNewAddressIfRequested(AddressService $addresses): void
    {
        $user = auth()->user();
        if (! $user || ! $this->saveNewAddress || $this->selectedAddressId !== null) {
            return;
        }

        $addresses->saveForUser($user, [
            'recipient' => $this->guestName,
            'phone' => $this->guestPhone,
            'address' => $this->address,
            'destination_id' => $this->destinationId,
            'destination_label' => $this->destinationLabel,
            'postal_code' => $this->postalCode !== '' ? $this->postalCode : null,
            'is_default' => false,
        ]);
    }

    /**
     * @return Collection<int, Address>
     */
    protected function userSavedAddresses(AddressService $addresses): Collection
    {
        $user = auth()->user();

        return $user ? $addresses->listForUser($user) : collect();
    }

    abstract protected function refreshShippingQuote(ShippingService $shipping): void;
}
