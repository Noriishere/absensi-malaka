<x-guest-layout>
    <x-slot name="title">Ganti Password</x-slot>

    <h1 class="text-xl font-semibold text-slate-900">Buat password baru</h1>
    <p class="mt-1 text-sm text-slate-600">Kamu masih memakai password sementara dari BPH. Ganti dulu sebelum lanjut.</p>

    <form method="POST" action="{{ route('password.change.store') }}" class="mt-6 space-y-5">
        @csrf

        <div>
            <x-input-label for="password" value="Password baru" />
            <x-text-input id="password" class="mt-1.5 block w-full" type="password" name="password" required autofocus autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
            <p class="mt-1.5 text-xs text-slate-600">Minimal 8 karakter.</p>
        </div>

        <div>
            <x-input-label for="password_confirmation" value="Ulangi password baru" />
            <x-text-input id="password_confirmation" class="mt-1.5 block w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <x-primary-button class="w-full">
            Simpan password
        </x-primary-button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-4">
        @csrf
        <button type="submit" class="min-h-11 w-full text-sm font-medium text-slate-600 underline-offset-4 hover:text-slate-900 hover:underline">
            Keluar
        </button>
    </form>
</x-guest-layout>
