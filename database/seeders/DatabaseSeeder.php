<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Data wajib, aman dijalankan ulang.
        $this->call([SettingSeeder::class, CategorySeeder::class, AdminSeeder::class]);

        // Data contoh, jangan sampai masuk ke toko asli.
        if (! app()->isProduction()) {
            $this->call([ProductSeeder::class, GallerySeeder::class, OrderSeeder::class]);
        }
    }
}
