<?php

namespace App\Livewire\Shop\Account;

use App\Models\User;
use App\Services\AddressService;
use App\Services\ShippingService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::shop', [
    'title' => 'Buku Alamat',
    'description' => 'Kelola daftar alamat pengiriman tersimpan untuk checkout yang lebih cepat.',
])]
class AddressBook extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    public string $recipient = '';

    public string $phone = '';

    public string $address = '';

    public string $postalCode = '';

    public string $destinationSearch = '';

    public string $destinationId = '';

    public string $destinationLabel = '';

    /** @var list<array{id: string, label: string, subdistrict_name: string, district_name: string, city_name: string, province_name: string, zip_code: string}> */
    public array $destinationResults = [];

    public bool $destinationSearched = false;

    public bool $isDefault = false;

    public function startCreate(): void
    {
        $this->resetForm();
        /** @var User $user */
        $user = auth()->user();
        $this->recipient = (string) $user->name;
        $this->phone = (string) ($user->phone ?? '');
        $this->showForm = true;
    }

    public function startEdit(int $addressId, AddressService $service): void
    {
        /** @var User $user */
        $user = auth()->user();
        $record = $service->listForUser($user)->firstWhere('id', $addressId);

        if (! $record) {
            return;
        }

        $this->editingId = $record->id;
        $this->recipient = (string) $record->recipient;
        $this->phone = (string) $record->phone;
        $this->address = (string) $record->address;
        $this->postalCode = (string) ($record->postal_code ?? '');
        $this->destinationId = (string) ($record->destination_id ?? '');
        $this->destinationLabel = (string) ($record->destination_label ?? '');
        $this->isDefault = (bool) $record->is_default;
        $this->destinationSearch = '';
        $this->destinationResults = [];
        $this->destinationSearched = false;
        $this->showForm = true;
        $this->resetValidation();
    }

    public function cancelForm(): void
    {
        $this->resetForm();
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

    public function selectDestination(int $index): void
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
    }

    public function clearDestination(): void
    {
        $this->destinationId = '';
        $this->destinationLabel = '';
    }

    public function save(AddressService $service): void
    {
        /** @var User $user */
        $user = auth()->user();

        $this->recipient = trim($this->recipient);
        $this->phone = trim($this->phone);
        $this->address = trim($this->address);
        $this->postalCode = trim($this->postalCode);

        $validated = $this->validate([
            'recipient' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s]{9,20}$/'],
            'destinationId' => ['required', 'string', 'max:50'],
            'destinationLabel' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'min:8', 'max:500'],
            'postalCode' => ['nullable', 'string', 'max:10'],
        ], [
            'recipient.required' => 'Nama penerima wajib diisi.',
            'phone.required' => 'Nomor HP penerima wajib diisi.',
            'phone.regex' => 'Format nomor HP tidak valid (9–20 digit).',
            'destinationId.required' => 'Pilih kecamatan atau kota tujuan terlebih dahulu.',
            'address.required' => 'Alamat lengkap wajib diisi.',
            'address.min' => 'Tulis alamat lengkap minimal 8 karakter.',
        ]);

        $service->saveForUser($user, [
            'recipient' => $validated['recipient'],
            'phone' => $validated['phone'],
            'destination_id' => $validated['destinationId'],
            'destination_label' => $validated['destinationLabel'],
            'address' => $validated['address'],
            'postal_code' => $validated['postalCode'] ?? null,
            'is_default' => $this->isDefault,
        ], $this->editingId);

        $message = $this->editingId !== null ? 'Alamat diperbarui.' : 'Alamat baru disimpan.';
        $this->resetForm();
        $this->dispatch('toast', message: $message);
    }

    public function setDefault(int $addressId, AddressService $service): void
    {
        /** @var User $user */
        $user = auth()->user();

        $service->setDefault($user, $addressId);
        $this->dispatch('toast', message: 'Alamat utama diperbarui.');
    }

    public function delete(int $addressId, AddressService $service): void
    {
        /** @var User $user */
        $user = auth()->user();

        $service->deleteForUser($user, $addressId);
        $this->dispatch('toast', message: 'Alamat dihapus.');
    }

    private function resetForm(): void
    {
        $this->reset([
            'showForm',
            'editingId',
            'recipient',
            'phone',
            'address',
            'postalCode',
            'destinationSearch',
            'destinationId',
            'destinationLabel',
            'destinationResults',
            'destinationSearched',
            'isDefault',
        ]);
        $this->resetValidation();
    }

    public function render(AddressService $service): View
    {
        /** @var User $user */
        $user = auth()->user();

        return view('shop.account.addresses', [
            'addresses' => $service->listForUser($user),
        ]);
    }
}
