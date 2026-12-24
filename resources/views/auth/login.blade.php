<x-guest-layout>
    <x-slot name="title">Masuk</x-slot>

    <h1 class="text-xl font-semibold text-slate-900">Masuk</h1>
    <p class="mt-1 text-sm text-slate-600">Gunakan NIM dan password dari BPH.</p>

    <x-auth-session-status class="mt-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-5">
        @csrf

        <div>
            <x-input-label for="nim" value="NIM" />
            <x-text-input id="nim" class="mt-1.5 block w-full" type="text" name="nim" :value="old('nim')" inputmode="numeric" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('nim')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" value="Password" />
            <x-text-input id="password" class="mt-1.5 block w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <label for="remember" class="flex min-h-11 items-center gap-2.5">
            <input id="remember" type="checkbox" value="1" class="size-5 rounded border-slate-300 text-brand-600 focus:ring-brand-600" name="remember" @checked(old('remember'))>
            <span class="text-sm text-slate-700">Ingat saya di perangkat ini</span>
        </label>

        <x-primary-button class="w-full">
            Masuk
        </x-primary-button>

        <p class="text-center text-sm text-slate-600">Lupa password? Minta BPH untuk meresetnya.</p>
    </form>
</x-guest-layout>
