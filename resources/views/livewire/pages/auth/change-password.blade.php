<?php

use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] #[Title('Ganti Password')] class extends Component
{
    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        if (! Auth::user()->must_change_password) {
            $this->redirect(route('dashboard', absolute: false), navigate: true);
        }
    }

    /**
     * Replace the temporary password and unlock the rest of the application.
     */
    public function updatePassword(): void
    {
        $validated = $this->validate([
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ]);

        $user = Auth::user();

        if (Hash::check($validated['password'], $user->password)) {
            $this->reset('password', 'password_confirmation');

            throw ValidationException::withMessages([
                'password' => 'Password baru harus berbeda dari password sementara.',
            ]);
        }

        $user->update([
            'password' => $validated['password'],
            'must_change_password' => false,
        ]);

        $this->redirect(route('dashboard', absolute: false), navigate: true);
    }

    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect(route('login'), navigate: true);
    }
}; ?>

<div>
    <h1 class="text-xl font-semibold text-slate-900">Buat password baru</h1>
    <p class="mt-1 text-sm text-slate-600">Kamu masih memakai password sementara dari BPH. Ganti dulu sebelum lanjut.</p>

    <form wire:submit="updatePassword" class="mt-6 space-y-5">
        <div>
            <x-input-label for="password" value="Password baru" />
            <x-text-input wire:model="password" id="password" class="mt-1.5 block w-full" type="password" name="password" required autofocus autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
            <p class="mt-1.5 text-xs text-slate-600">Minimal 8 karakter.</p>
        </div>

        <div>
            <x-input-label for="password_confirmation" value="Ulangi password baru" />
            <x-text-input wire:model="password_confirmation" id="password_confirmation" class="mt-1.5 block w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <x-primary-button class="w-full" wire:loading.attr="disabled" wire:target="updatePassword">
            Simpan password
        </x-primary-button>
    </form>

    <button type="button" wire:click="logout" class="mt-4 min-h-11 w-full text-sm font-medium text-slate-600 underline-offset-4 hover:text-slate-900 hover:underline">
        Keluar
    </button>
</div>
