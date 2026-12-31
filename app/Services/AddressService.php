<?php

namespace App\Services;

use App\Models\Address;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Pengelola buku alamat pelanggan dan penentuan alamat utama (F16).
 */
class AddressService
{
    /**
     * @return Collection<int, Address>
     */
    public function listForUser(User $user): Collection
    {
        return $user->addresses()
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get();
    }

    public function defaultForUser(User $user): ?Address
    {
        return $user->addresses()
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * @param  array{
     *     recipient: string,
     *     phone: string,
     *     address: string,
     *     destination_id: string,
     *     destination_label: string,
     *     postal_code?: ?string,
     *     is_default?: bool
     * }  $data
     */
    public function saveForUser(User $user, array $data, ?int $addressId = null): Address
    {
        return DB::transaction(function () use ($user, $data, $addressId): Address {
            $makeDefault = (bool) ($data['is_default'] ?? false);
            $hasExisting = $user->addresses()->exists();

            if (! $hasExisting) {
                $makeDefault = true;
            }

            if ($makeDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            $payload = [
                'recipient' => trim($data['recipient']),
                'phone' => trim($data['phone']),
                'address' => trim($data['address']),
                'destination_id' => trim($data['destination_id']),
                'destination_label' => trim($data['destination_label']),
                'postal_code' => isset($data['postal_code']) && trim((string) $data['postal_code']) !== ''
                    ? trim((string) $data['postal_code'])
                    : null,
                'is_default' => $makeDefault,
            ];

            if ($addressId !== null) {
                $existing = $user->addresses()->whereKey($addressId)->lockForUpdate()->firstOrFail();
                $existing->update($payload);

                $this->ensureOneDefault($user);

                return $existing->fresh();
            }

            return $user->addresses()->create($payload);
        });
    }

    public function setDefault(User $user, int $addressId): Address
    {
        return DB::transaction(function () use ($user, $addressId): Address {
            $target = $user->addresses()->whereKey($addressId)->lockForUpdate()->firstOrFail();
            $user->addresses()->update(['is_default' => false]);
            $target->update(['is_default' => true]);

            return $target->fresh();
        });
    }

    public function deleteForUser(User $user, int $addressId): void
    {
        DB::transaction(function () use ($user, $addressId): void {
            $target = $user->addresses()->whereKey($addressId)->lockForUpdate()->firstOrFail();
            $wasDefault = $target->is_default;
            $target->delete();

            if ($wasDefault) {
                $this->ensureOneDefault($user);
            }
        });
    }

    private function ensureOneDefault(User $user): void
    {
        if (! $user->addresses()->where('is_default', true)->exists()) {
            $fallback = $user->addresses()->latest('id')->first();
            $fallback?->update(['is_default' => true]);
        }
    }
}
