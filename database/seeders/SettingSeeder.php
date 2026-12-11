<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'dp_percent' => 50,
            'weekly_preorder_quota' => 20,
            'dp_expiry_hours' => 24,
            'remaining_expiry_days' => 3,
            'packaging_weight_gram' => 150,
            'free_revisions' => 1,
            'cancellation_policy' => 'Sebelum produksi, DP dikembalikan sesuai kesepakatan. Setelah produksi dimulai, DP hangus.',
            // Contoh; nilai asli diisi lewat Pengaturan admin (F14).
            'admin_whatsapp' => '6281200000000',
            'bank_accounts' => [['bank' => 'BCA', 'number' => '0000000000', 'name' => 'Loopie Carry']],
            'qris_image' => null,
            'origin_address' => null,
            'origin_destination_id' => null,
        ];

        // Nilai yang sudah diubah admin tidak ditimpa.
        foreach ($defaults as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }

        Setting::flushCache();
    }
}
