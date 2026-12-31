<?php

namespace App\Livewire\Shop\Account;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::shop', [
    'title' => 'Akun Saya',
    'description' => 'Kelola profil, buku alamat, pesanan, dan request custom Anda di Loopie Carry.',
])]
class Profile extends Component
{
    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $currentPassword = '';

    public string $newPassword = '';

    public string $newPasswordConfirmation = '';

    public function mount(): void
    {
        /** @var User $user */
        $user = auth()->user();

        $this->name = (string) $user->name;
        $this->email = (string) $user->email;
        $this->phone = (string) ($user->phone ?? '');
    }

    public function saveProfile(): void
    {
        /** @var User $user */
        $user = auth()->user();

        $this->name = trim($this->name);
        $this->email = trim($this->email);
        $this->phone = trim($this->phone);

        $validated = $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'regex:/^[0-9+\-\s]{9,20}$/'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah digunakan akun lain.',
            'phone.regex' => 'Format nomor HP tidak valid (9–20 digit).',
        ]);

        $emailChanged = $validated['email'] !== $user->email;

        $user->forceFill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] !== '' ? $validated['phone'] : null,
            'email_verified_at' => $emailChanged ? null : $user->email_verified_at,
        ])->save();

        $this->dispatch('toast', message: 'Profil akun berhasil diperbarui.');
    }

    public function updatePassword(): void
    {
        /** @var User $user */
        $user = auth()->user();

        $this->validate([
            'currentPassword' => ['required', 'current_password'],
            'newPassword' => ['required', 'string', Password::default(), 'same:newPasswordConfirmation'],
            'newPasswordConfirmation' => ['required', 'string'],
        ], [
            'currentPassword.required' => 'Masukkan kata sandi saat ini.',
            'currentPassword.current_password' => 'Kata sandi saat ini tidak cocok.',
            'newPassword.required' => 'Masukkan kata sandi baru.',
            'newPassword.same' => 'Konfirmasi kata sandi baru tidak cocok.',
            'newPasswordConfirmation.required' => 'Ulangi kata sandi baru.',
        ]);

        $user->forceFill([
            'password' => Hash::make($this->newPassword),
        ])->save();

        $this->reset(['currentPassword', 'newPassword', 'newPasswordConfirmation']);
        $this->dispatch('toast', message: 'Kata sandi berhasil diperbarui.');
    }

    public function render(): View
    {
        /** @var User $user */
        $user = auth()->user();

        return view('shop.account.profile', [
            'user' => $user,
            'ordersCount' => $user->orders()->count(),
            'customCount' => $user->customRequests()->count(),
            'addressesCount' => $user->addresses()->count(),
        ]);
    }
}
