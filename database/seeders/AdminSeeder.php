<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('loopie.admin.email');
        $password = config('loopie.admin.password');

        if (! $email || ! $password) {
            $this->command?->warn('Akun admin dilewati: isi ADMIN_EMAIL dan ADMIN_PASSWORD di .env, lalu jalankan seeder lagi.');

            return;
        }

        $user = User::firstOrNew(['email' => strtolower($email)]);

        if (! $user->exists) {
            $user->fill(['name' => 'Admin Loopie', 'password' => $password]);
        }

        $user->forceFill(['role' => 'admin', 'email_verified_at' => $user->email_verified_at ?? now()])->save();
    }
}
