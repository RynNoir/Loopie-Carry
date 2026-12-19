<?php

namespace App\Services;

use App\Enums\CustomRequestStatus;
use App\Models\CustomRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Throwable;

/**
 * Pengelola pengajuan request custom dan penawaran admin (F12).
 */
class CustomRequestService
{
    public const MAX_IMAGES = 3;

    public function __construct(
        private readonly ImageUploader $uploader,
        private readonly PricingService $pricing,
    ) {}

    /**
     * Simpan pengajuan request custom baru beserta maksimal 3 foto referensi.
     *
     * @param  array{
     *     user_id?: ?int,
     *     guest_name: string,
     *     phone: string,
     *     category_id: int,
     *     description: string,
     *     colors?: ?string,
     *     size_note?: ?string,
     *     needed_by?: ?string
     * }  $data
     * @param  list<UploadedFile>  $photos
     */
    public function submit(array $data, array $photos = []): CustomRequest
    {
        $storedPaths = [];
        foreach (array_slice($photos, 0, self::MAX_IMAGES) as $index => $photo) {
            $storedPaths[] = $this->uploader->store($photo, 'custom-requests', "photos.{$index}");
        }

        try {
            return DB::transaction(function () use ($data, $storedPaths): CustomRequest {
                $request = CustomRequest::create([
                    'user_id' => $data['user_id'] ?? null,
                    'guest_name' => trim((string) $data['guest_name']),
                    'phone' => trim((string) $data['phone']),
                    'category_id' => (int) $data['category_id'],
                    'description' => trim((string) $data['description']),
                    'colors' => isset($data['colors']) && trim((string) $data['colors']) !== ''
                        ? trim((string) $data['colors'])
                        : null,
                    'size_note' => isset($data['size_note']) && trim((string) $data['size_note']) !== ''
                        ? trim((string) $data['size_note'])
                        : null,
                    'needed_by' => ! empty($data['needed_by']) ? $data['needed_by'] : null,
                    'status' => CustomRequestStatus::Diajukan,
                ]);

                foreach ($storedPaths as $path) {
                    $request->images()->create(['path' => $path]);
                }

                return $request->fresh(['category', 'images']);
            });
        } catch (Throwable $e) {
            foreach ($storedPaths as $path) {
                $this->uploader->delete($path);
            }

            throw $e;
        }
    }

    public function markInReview(int $customRequestId): CustomRequest
    {
        return DB::transaction(function () use ($customRequestId): CustomRequest {
            $request = CustomRequest::query()->lockForUpdate()->findOrFail($customRequestId);
            $request->transitionTo(CustomRequestStatus::Ditinjau);

            return $request->fresh(['category', 'images', 'order']);
        });
    }

    public function sendOffer(
        int $customRequestId,
        int $offeredPrice,
        int $offeredWeightGram,
        ?string $adminNote = null,
    ): CustomRequest {
        return DB::transaction(function () use ($customRequestId, $offeredPrice, $offeredWeightGram, $adminNote): CustomRequest {
            $request = CustomRequest::query()->lockForUpdate()->findOrFail($customRequestId);
            $request->transitionTo(CustomRequestStatus::PenawaranDikirim);
            $request->update([
                'offered_price' => $offeredPrice,
                'offered_weight_gram' => $offeredWeightGram,
                'admin_note' => $adminNote !== null && trim($adminNote) !== '' ? trim($adminNote) : null,
            ]);

            return $request->fresh(['category', 'images', 'order']);
        });
    }

    public function reject(int $customRequestId, ?string $adminNote = null): CustomRequest
    {
        return DB::transaction(function () use ($customRequestId, $adminNote): CustomRequest {
            $request = CustomRequest::query()->lockForUpdate()->findOrFail($customRequestId);
            $request->transitionTo(CustomRequestStatus::Ditolak);
            $request->update([
                'admin_note' => $adminNote !== null && trim($adminNote) !== '' ? trim($adminNote) : null,
            ]);

            return $request->fresh(['category', 'images', 'order']);
        });
    }

    public function cancel(int $customRequestId): CustomRequest
    {
        return DB::transaction(function () use ($customRequestId): CustomRequest {
            $request = CustomRequest::query()->lockForUpdate()->findOrFail($customRequestId);
            $request->transitionTo(CustomRequestStatus::Dibatalkan);

            return $request->fresh(['category', 'images', 'order']);
        });
    }

    public function signedOfferUrl(CustomRequest $customRequest): string
    {
        return URL::signedRoute('custom.offer', ['customRequest' => $customRequest->id]);
    }

    /**
     * Link WhatsApp dari admin ke pembeli berisi ringkasan penawaran dan tautan bertanda tangan.
     */
    public function buyerWhatsappUrl(CustomRequest $customRequest): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $customRequest->phone) ?? '';
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        $offerUrl = $this->signedOfferUrl($customRequest);
        $categoryName = $customRequest->category?->name ?? 'pesanan custom';

        if ($customRequest->status === CustomRequestStatus::PenawaranDikirim && $customRequest->offered_price) {
            $dpAmount = $this->pricing->downPayment($customRequest->offered_price);
            $dpPercent = (int) setting('dp_percent', 50);
            $message = "Halo Kak {$customRequest->guest_name}, penawaran untuk request custom #REQ-{$customRequest->id} ({$categoryName}) di Loopie Carry sudah siap!\n"
                .'Estimasi harga: '.rupiah($customRequest->offered_price)."\n"
                ."DP ({$dpPercent}%): ".rupiah($dpAmount)."\n"
                ."Lihat detail & setujui penawaran di sini:\n{$offerUrl}";
        } elseif ($customRequest->status === CustomRequestStatus::Ditolak) {
            $reason = $customRequest->admin_note ?: 'Belum dapat kami kerjakan saat ini.';
            $message = "Halo Kak {$customRequest->guest_name}, mohon maaf request custom #REQ-{$customRequest->id} di Loopie Carry belum bisa kami proses. Catatan: {$reason}";
        } else {
            $message = "Halo Kak {$customRequest->guest_name}, kami sedang meninjau request custom #REQ-{$customRequest->id} ({$categoryName}) di Loopie Carry. Pantau statusnya di sini: {$offerUrl}";
        }

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($message);
    }
}
