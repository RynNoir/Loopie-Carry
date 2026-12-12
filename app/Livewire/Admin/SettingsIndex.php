<?php

namespace App\Livewire\Admin;

use App\Models\Setting;
use App\Services\ImageUploader;
use App\Services\ShippingService;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts::admin', ['title' => 'Pengaturan'])]
class SettingsIndex extends Component
{
    use WithFileUploads;

    public string $dp_percent = '50';

    public string $weekly_preorder_quota = '20';

    public string $dp_expiry_hours = '24';

    public string $remaining_expiry_days = '3';

    public string $packaging_weight_gram = '150';

    public string $free_revisions = '1';

    public string $cancellation_policy = '';

    public string $admin_whatsapp = '';

    public string $origin_address = '';

    public string $origin_destination_id = '';

    public string $origin_destination_label = '';

    public string $destinationSearch = '';

    /** @var list<array{id: string, label: string, subdistrict_name: string, district_name: string, city_name: string, province_name: string, zip_code: string}> */
    public array $destinationResults = [];

    public bool $destinationSearched = false;

    /** @var list<array{bank: string, number: string, name: string}> */
    public array $bank_accounts = [];

    public ?string $qris_image = null;

    public $qrisUpload = null;

    public bool $removeQris = false;

    public function mount(): void
    {
        $this->dp_percent = (string) setting('dp_percent', 50);
        $this->weekly_preorder_quota = (string) setting('weekly_preorder_quota', 20);
        $this->dp_expiry_hours = (string) setting('dp_expiry_hours', 24);
        $this->remaining_expiry_days = (string) setting('remaining_expiry_days', 3);
        $this->packaging_weight_gram = (string) setting('packaging_weight_gram', 150);
        $this->free_revisions = (string) setting('free_revisions', 1);
        $this->cancellation_policy = (string) setting('cancellation_policy', '');
        $this->admin_whatsapp = (string) setting('admin_whatsapp', '');
        $this->origin_address = (string) (setting('origin_address') ?? '');
        $this->origin_destination_id = (string) (setting('origin_destination_id') ?? '');
        $this->origin_destination_label = (string) (setting('origin_destination_label') ?? '');

        $banks = setting('bank_accounts', []);
        $this->bank_accounts = is_array($banks) && $banks !== []
            ? array_values(array_map(fn ($row) => [
                'bank' => (string) ($row['bank'] ?? ''),
                'number' => (string) ($row['number'] ?? ''),
                'name' => (string) ($row['name'] ?? ''),
            ], $banks))
            : [['bank' => '', 'number' => '', 'name' => '']];

        $qris = setting('qris_image');
        $this->qris_image = is_string($qris) && $qris !== '' ? $qris : null;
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

        $this->origin_destination_id = trim((string) ($selected['id'] ?? ''));
        $this->origin_destination_label = trim((string) ($selected['label'] ?? ''));
        $this->destinationSearch = '';
        $this->destinationResults = [];
        $this->destinationSearched = false;
    }

    public function clearDestination(): void
    {
        $this->origin_destination_id = '';
        $this->origin_destination_label = '';
    }

    public function updatedOriginDestinationId(): void
    {
        $this->origin_destination_label = '';
    }

    public function addBankAccount(): void
    {
        $this->bank_accounts[] = ['bank' => '', 'number' => '', 'name' => ''];
    }

    public function removeBankAccount(int $index): void
    {
        if (count($this->bank_accounts) <= 1) {
            return;
        }

        unset($this->bank_accounts[$index]);
        $this->bank_accounts = array_values($this->bank_accounts);
    }

    public function updatedQrisUpload(): void
    {
        if ($this->qrisUpload === null) {
            return;
        }

        $this->validateOnly('qrisUpload', [
            'qrisUpload' => ImageUploader::RULES,
        ], ImageUploader::MESSAGES);

        $this->removeQris = false;
    }

    public function removeQrisImage(): void
    {
        $this->qrisUpload = null;
        $this->removeQris = true;
    }

    public function save(ImageUploader $uploader): void
    {
        $this->admin_whatsapp = $this->normalizeWhatsapp($this->admin_whatsapp);
        $this->origin_destination_id = trim($this->origin_destination_id);
        $this->origin_destination_label = trim($this->origin_destination_label);
        $this->origin_address = trim($this->origin_address);
        $this->cancellation_policy = trim($this->cancellation_policy);

        $rules = [
            'dp_percent' => ['required', 'integer', 'min:1', 'max:100'],
            'weekly_preorder_quota' => ['required', 'integer', 'min:1', 'max:10000'],
            'dp_expiry_hours' => ['required', 'integer', 'min:1', 'max:720'],
            'remaining_expiry_days' => ['required', 'integer', 'min:1', 'max:90'],
            'packaging_weight_gram' => ['required', 'integer', 'min:0', 'max:10000'],
            'free_revisions' => ['required', 'integer', 'min:0', 'max:20'],
            'cancellation_policy' => ['required', 'string', 'max:1000'],
            'admin_whatsapp' => ['required', 'string', 'regex:/^62[0-9]{8,13}$/'],
            'origin_address' => ['nullable', 'string', 'max:500'],
            'origin_destination_id' => ['nullable', 'string', 'max:50'],
            'origin_destination_label' => ['nullable', 'string', 'max:255'],
            'bank_accounts' => ['required', 'array', 'min:1'],
            'bank_accounts.*.bank' => ['required', 'string', 'max:50'],
            'bank_accounts.*.number' => ['required', 'string', 'max:50'],
            'bank_accounts.*.name' => ['required', 'string', 'max:100'],
        ];

        if ($this->qrisUpload !== null) {
            $rules['qrisUpload'] = ImageUploader::RULES;
        }

        $messages = array_merge(ImageUploader::MESSAGES, [
            'admin_whatsapp.regex' => 'Nomor WhatsApp harus diawali 62 dan berisi 10–15 digit angka.',
            'bank_accounts.*.bank.required' => 'Nama bank wajib diisi.',
            'bank_accounts.*.number.required' => 'Nomor rekening wajib diisi.',
            'bank_accounts.*.name.required' => 'Nama pemilik rekening wajib diisi.',
        ]);

        $attributes = [
            'dp_percent' => 'persentase DP',
            'weekly_preorder_quota' => 'kuota pre-order mingguan',
            'dp_expiry_hours' => 'batas waktu bayar DP',
            'remaining_expiry_days' => 'batas waktu pelunasan',
            'packaging_weight_gram' => 'berat kemasan',
            'free_revisions' => 'jumlah revisi gratis',
            'cancellation_policy' => 'kebijakan pembatalan',
            'admin_whatsapp' => 'nomor WhatsApp admin',
            'origin_address' => 'alamat asal toko',
            'origin_destination_id' => 'ID tujuan asal',
            'bank_accounts' => 'daftar rekening bank',
        ];

        $validated = $this->validate($rules, $messages, $attributes);

        $qrisPath = $this->qris_image;
        $oldQrisPath = $this->qris_image;

        if ($this->qrisUpload !== null) {
            $qrisPath = $uploader->store($this->qrisUpload, 'settings', 'qrisUpload');
            if ($oldQrisPath && $oldQrisPath !== $qrisPath) {
                $uploader->delete($oldQrisPath);
            }
        } elseif ($this->removeQris) {
            if ($oldQrisPath) {
                $uploader->delete($oldQrisPath);
            }
            $qrisPath = null;
        }

        $cleanedBanks = array_values(array_map(fn (array $row) => [
            'bank' => trim($row['bank']),
            'number' => trim($row['number']),
            'name' => trim($row['name']),
        ], $validated['bank_accounts']));

        $settings = [
            'dp_percent' => (int) $validated['dp_percent'],
            'weekly_preorder_quota' => (int) $validated['weekly_preorder_quota'],
            'dp_expiry_hours' => (int) $validated['dp_expiry_hours'],
            'remaining_expiry_days' => (int) $validated['remaining_expiry_days'],
            'packaging_weight_gram' => (int) $validated['packaging_weight_gram'],
            'free_revisions' => (int) $validated['free_revisions'],
            'cancellation_policy' => $validated['cancellation_policy'],
            'admin_whatsapp' => $validated['admin_whatsapp'],
            'origin_address' => $validated['origin_address'] !== '' ? $validated['origin_address'] : null,
            'origin_destination_id' => $validated['origin_destination_id'] !== '' ? $validated['origin_destination_id'] : null,
            'origin_destination_label' => $validated['origin_destination_id'] !== '' && $validated['origin_destination_label'] !== ''
                ? $validated['origin_destination_label']
                : null,
            'bank_accounts' => $cleanedBanks,
            'qris_image' => $qrisPath,
        ];

        foreach ($settings as $key => $value) {
            Setting::set($key, $value);
        }

        $this->qris_image = $qrisPath;
        $this->qrisUpload = null;
        $this->removeQris = false;
        $this->bank_accounts = $cleanedBanks;

        $this->dispatch('toast', message: 'Pengaturan toko disimpan.');
    }

    public function render()
    {
        $qrisUrl = null;
        if ($this->qrisUpload !== null && ! $this->getErrorBag()->has('qrisUpload')) {
            $qrisUrl = $this->qrisUpload->temporaryUrl();
        } elseif (! $this->removeQris && $this->qris_image) {
            $qrisUrl = Storage::disk('public')->url($this->qris_image);
        }

        return view('admin.settings.index', [
            'qrisUrl' => $qrisUrl,
        ]);
    }

    private function normalizeWhatsapp(string $value): string
    {
        $digits = preg_replace('/\D+/', '', $value) ?? '';

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        return $digits;
    }
}
