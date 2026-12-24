<x-app-layout>
    <x-slot name="title">Profil</x-slot>

    <x-slot name="header">
        <h1 class="text-2xl font-semibold text-slate-900">Profil</h1>
    </x-slot>

    <div class="grid gap-6 lg:grid-cols-[1fr_1fr]">
        <div class="rounded-xl border border-slate-200 bg-white p-5 sm:p-8">
            <livewire:profile.update-profile-information-form />
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 sm:p-8">
            <livewire:profile.update-password-form />
        </div>
    </div>
</x-app-layout>
