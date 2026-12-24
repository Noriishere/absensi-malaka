<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] #[Title('Masuk')] class extends Component
{
    public LoginForm $form;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->form->authenticate();

        Session::regenerate();

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <h1 class="text-xl font-semibold text-slate-900">Masuk</h1>
    <p class="mt-1 text-sm text-slate-600">Gunakan NIM dan password dari BPH.</p>

    <x-auth-session-status class="mt-4" :status="session('status')" />

    <form wire:submit="login" class="mt-6 space-y-5">
        <div>
            <x-input-label for="nim" value="NIM" />
            <x-text-input wire:model="form.nim" id="nim" class="mt-1.5 block w-full" type="text" name="nim" inputmode="numeric" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('form.nim')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" value="Password" />
            <x-text-input wire:model="form.password" id="password" class="mt-1.5 block w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('form.password')" class="mt-2" />
        </div>

        <label for="remember" class="flex min-h-11 items-center gap-2.5">
            <input wire:model="form.remember" id="remember" type="checkbox" class="size-5 rounded border-slate-300 text-brand-600 focus:ring-brand-600" name="remember">
            <span class="text-sm text-slate-700">Ingat saya di perangkat ini</span>
        </label>

        <x-primary-button class="w-full" wire:loading.attr="disabled" wire:target="login">
            <span wire:loading.remove wire:target="login">Masuk</span>
            <span wire:loading wire:target="login">Memeriksa...</span>
        </x-primary-button>

        <p class="text-center text-sm text-slate-600">Lupa password? Minta BPH untuk meresetnya.</p>
    </form>
</div>
