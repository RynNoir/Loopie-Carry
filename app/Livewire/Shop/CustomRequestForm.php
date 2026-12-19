<?php

namespace App\Livewire\Shop;

use App\Models\Category;
use App\Models\CustomRequest;
use App\Services\CustomRequestService;
use App\Services\ImageUploader;
use App\Services\PricingService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\URL;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts::shop', [
    'title' => 'Pesan Custom',
    'description' => 'Ajukan pesanan rajutan custom impianmu ke Loopie Carry. Admin akan mengirimkan penawaran harga dalam 1x24 jam.',
])]
class CustomRequestForm extends Component
{
    use WithFileUploads;

    private const RECENT_SESSION_KEY = 'custom_requests.recent';

    public string $categoryId = '';

    public string $guestName = '';

    public string $phone = '';

    public string $description = '';

    public string $colors = '';

    public string $sizeNote = '';

    public string $neededBy = '';

    /** @var list<mixed> */
    public array $photos = [];

    /** @var list<mixed> */
    public array $newPhotos = [];

    public bool $agreedPolicy = false;

    public ?int $submittedRequestId = null;

    public string $submittedOfferUrl = '';

    /** @var list<string> */
    public array $colorPresets = ['Burgundy', 'Blush Pink', 'Warm Cream', 'Sage', 'Lainnya'];

    public function mount(): void
    {
        $firstCategory = Category::query()->orderBy('sort')->value('id');
        if ($firstCategory) {
            $this->categoryId = (string) $firstCategory;
        }

        if ($user = auth()->user()) {
            $this->guestName = (string) ($user->name ?? '');
            $this->phone = (string) ($user->phone ?? '');
        }
    }

    public function selectColorPreset(string $preset): void
    {
        if ($preset === 'Lainnya') {
            if (in_array($this->colors, array_slice($this->colorPresets, 0, -1), true)) {
                $this->colors = '';
            }

            return;
        }

        $this->colors = $preset;
    }

    public function updatedNewPhotos(): void
    {
        if ($this->newPhotos === []) {
            return;
        }

        $this->validate([
            'newPhotos' => ['array', 'max:'.CustomRequestService::MAX_IMAGES],
            'newPhotos.*' => ImageUploader::RULES,
        ], array_merge(ImageUploader::MESSAGES, [
            'newPhotos.max' => 'Maksimal '.CustomRequestService::MAX_IMAGES.' gambar referensi.',
        ]));

        foreach ($this->newPhotos as $file) {
            if (count($this->photos) >= CustomRequestService::MAX_IMAGES) {
                $this->addError('photos', 'Maksimal '.CustomRequestService::MAX_IMAGES.' gambar referensi.');

                break;
            }

            $this->photos[] = $file;
        }

        $this->newPhotos = [];
    }

    public function removePhoto(int $index): void
    {
        if (! isset($this->photos[$index])) {
            return;
        }

        unset($this->photos[$index]);
        $this->photos = array_values($this->photos);
        $this->resetErrorBag(['photos', 'photos.*']);
    }

    public function submit(CustomRequestService $service): void
    {
        $this->guestName = trim($this->guestName);
        $this->phone = trim($this->phone);
        $this->description = trim($this->description);
        $this->colors = trim($this->colors);
        $this->sizeNote = trim($this->sizeNote);

        $validated = $this->validate([
            'categoryId' => ['required', 'integer', 'exists:categories,id'],
            'guestName' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s]{9,20}$/'],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'colors' => ['nullable', 'string', 'max:255'],
            'sizeNote' => ['nullable', 'string', 'max:255'],
            'neededBy' => ['nullable', 'date', 'after_or_equal:today'],
            'photos' => ['array', 'max:'.CustomRequestService::MAX_IMAGES],
            'photos.*' => ImageUploader::RULES,
            'agreedPolicy' => ['accepted'],
        ], array_merge(ImageUploader::MESSAGES, [
            'categoryId.required' => 'Pilih kategori produk.',
            'guestName.required' => 'Nama lengkap wajib diisi.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'phone.regex' => 'Format nomor WhatsApp tidak valid (9–20 digit).',
            'description.required' => 'Ceritakan model, motif, atau detail yang kamu inginkan.',
            'description.min' => 'Tuliskan deskripsi minimal 10 karakter.',
            'neededBy.after_or_equal' => 'Tanggal dibutuhkan minimal hari ini.',
            'photos.max' => 'Maksimal '.CustomRequestService::MAX_IMAGES.' gambar referensi.',
            'agreedPolicy.accepted' => 'Centang persetujuan Kebijakan Pre-order untuk mengirim request.',
        ]));

        $created = $service->submit([
            'user_id' => auth()->id(),
            'guest_name' => $validated['guestName'],
            'phone' => $validated['phone'],
            'category_id' => (int) $validated['categoryId'],
            'description' => $validated['description'],
            'colors' => $validated['colors'] ?? null,
            'size_note' => $validated['sizeNote'] ?? null,
            'needed_by' => $validated['neededBy'] ?? null,
        ], $this->photos);

        $recentIds = session(self::RECENT_SESSION_KEY, []);
        $recentIds = is_array($recentIds) ? $recentIds : [];
        array_unshift($recentIds, $created->id);
        session()->put(self::RECENT_SESSION_KEY, array_values(array_unique(array_slice($recentIds, 0, 5))));

        $this->submittedRequestId = $created->id;
        $this->submittedOfferUrl = $service->signedOfferUrl($created);

        $this->reset(['description', 'colors', 'sizeNote', 'neededBy', 'photos', 'newPhotos', 'agreedPolicy']);
        $this->dispatch('toast', message: "Request #REQ-{$created->id} berhasil dikirim!");
    }

    public function render(PricingService $pricing): View
    {
        $recentIds = session(self::RECENT_SESSION_KEY, []);
        $recentIds = is_array($recentIds) ? array_map('intval', $recentIds) : [];

        $recentRequests = CustomRequest::query()
            ->with(['category', 'order'])
            ->when(
                auth()->check(),
                fn ($query) => $query->where(function ($sub) use ($recentIds): void {
                    $sub->where('user_id', auth()->id());
                    if ($recentIds !== []) {
                        $sub->orWhereIn('id', $recentIds);
                    }
                }),
                fn ($query) => $recentIds !== [] ? $query->whereIn('id', $recentIds) : $query->whereRaw('1 = 0'),
            )
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(function (CustomRequest $req) use ($pricing): array {
                return [
                    'model' => $req,
                    'offer_url' => URL::signedRoute('custom.offer', ['customRequest' => $req->id]),
                    'dp_amount' => $req->offered_price ? $pricing->downPayment($req->offered_price) : null,
                ];
            });

        return view('shop.custom', [
            'categories' => Category::query()->orderBy('sort')->get(),
            'recentRequests' => $recentRequests,
            'dpPercent' => (int) setting('dp_percent', 50),
        ]);
    }
}
