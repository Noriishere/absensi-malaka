<x-guest-layout>
    <x-slot name="title">Konfirmasi Password</x-slot>

    <h1 class="text-xl font-semibold text-slate-900">Konfirmasi password</h1>
    <p class="mt-1 text-sm text-slate-600">Halaman ini butuh konfirmasi password sebelum dilanjutkan.</p>

    <form method="POST" action="{{ route('password.confirm.store') }}" class="mt-6 space-y-5">
        @csrf

        <div>
            <x-input-label for="password" value="Password" />
            <x-text-input id="password" class="mt-1.5 block w-full" type="password" name="password" required autofocus autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <x-primary-button class="w-full">
            Konfirmasi
        </x-primary-button>
    </form>
</x-guest-layout>
