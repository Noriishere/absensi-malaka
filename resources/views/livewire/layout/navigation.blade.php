<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect(route('login'), navigate: true);
    }
}; ?>

<nav x-data="{ open: false }" @keydown.escape.window="open = false" class="sticky top-0 z-30 border-b border-slate-200 bg-white">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 justify-between gap-4">
            <div class="flex items-center gap-6">
                <a href="{{ route('dashboard') }}" wire:navigate class="flex shrink-0 items-center gap-2.5">
                    <x-application-logo class="size-9 shrink-0" />
                    <span class="whitespace-nowrap text-base font-semibold text-slate-900">Absensi MALAKA</span>
                </a>

                <div class="hidden h-full gap-5 lg:flex">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" wire:navigate>
                        Beranda
                    </x-nav-link>
                    <x-nav-link :href="route('check-in')" :active="request()->routeIs('check-in')" wire:navigate>
                        Absen
                    </x-nav-link>
                    <x-nav-link :href="route('history')" :active="request()->routeIs('history')" wire:navigate>
                        Riwayat
                    </x-nav-link>

                    @can('manage-organization')
                        <x-nav-link :href="route('events.index')" :active="request()->routeIs('events.*')" wire:navigate>
                            Kegiatan
                        </x-nav-link>
                        <x-nav-link :href="route('reports.index')" :active="request()->routeIs('reports.*')" wire:navigate>
                            Rekap
                        </x-nav-link>
                        <x-nav-link :href="route('members.index')" :active="request()->routeIs('members.*')" wire:navigate>
                            Anggota
                        </x-nav-link>
                        <x-nav-link :href="route('divisions.index')" :active="request()->routeIs('divisions.*')" wire:navigate>
                            Divisi
                        </x-nav-link>
                    @endcan

                    @can('manage-system')
                        <x-nav-link :href="route('periods.index')" :active="request()->routeIs('periods.*')" wire:navigate>
                            Periode
                        </x-nav-link>
                        <x-nav-link :href="route('settings.index')" :active="request()->routeIs('settings.*')" wire:navigate>
                            Pengaturan
                        </x-nav-link>
                    @endcan
                </div>
            </div>

            <div class="hidden lg:flex lg:items-center">
                <x-dropdown align="right" width="w-60">
                    <x-slot name="trigger">
                        <button type="button" class="inline-flex min-h-11 shrink-0 items-center gap-2 whitespace-nowrap rounded-lg px-3 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-100 hover:text-slate-900">
                            <span x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></span>
                            <svg class="size-4 fill-current" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <div class="border-b border-slate-100 px-4 py-3">
                            <p class="text-sm font-medium text-slate-900">{{ auth()->user()->nim }}</p>
                            <p class="text-xs text-slate-600">{{ auth()->user()->role->label() }}</p>
                        </div>

                        <x-dropdown-link :href="route('profile')" wire:navigate>
                            Profil
                        </x-dropdown-link>

                        <button type="button" wire:click="logout" class="block w-full px-4 py-2.5 text-start text-sm text-slate-700 transition-colors hover:bg-slate-100 focus:bg-slate-100">
                            Keluar
                        </button>
                    </x-slot>
                </x-dropdown>
            </div>

            <div class="-me-2 flex items-center lg:hidden">
                <button type="button" @click="open = ! open" :aria-expanded="open" aria-controls="mobile-menu" class="inline-flex size-11 items-center justify-center rounded-lg text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900">
                    <span class="sr-only">Buka menu</span>
                    <svg class="size-6" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div id="mobile-menu" x-show="open" x-cloak class="border-t border-slate-200 bg-white lg:hidden">
        <div class="space-y-1 pt-2 pb-3">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" wire:navigate>
                Beranda
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('check-in')" :active="request()->routeIs('check-in')" wire:navigate>
                Absen
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('history')" :active="request()->routeIs('history')" wire:navigate>
                Riwayat
            </x-responsive-nav-link>

            @can('manage-organization')
                <x-responsive-nav-link :href="route('events.index')" :active="request()->routeIs('events.*')" wire:navigate>
                    Kegiatan
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('reports.index')" :active="request()->routeIs('reports.*')" wire:navigate>
                    Rekap
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('members.index')" :active="request()->routeIs('members.*')" wire:navigate>
                    Anggota
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('divisions.index')" :active="request()->routeIs('divisions.*')" wire:navigate>
                    Divisi
                </x-responsive-nav-link>
            @endcan

            @can('manage-system')
                <x-responsive-nav-link :href="route('periods.index')" :active="request()->routeIs('periods.*')" wire:navigate>
                    Periode
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('settings.index')" :active="request()->routeIs('settings.*')" wire:navigate>
                    Pengaturan
                </x-responsive-nav-link>
            @endcan
        </div>

        <div class="border-t border-slate-200 pt-4 pb-2">
            <div class="px-4">
                <p class="text-base font-medium text-slate-900" x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></p>
                <p class="text-sm text-slate-600">{{ auth()->user()->nim }} &middot; {{ auth()->user()->role->label() }}</p>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile')" :active="request()->routeIs('profile')" wire:navigate>
                    Profil
                </x-responsive-nav-link>

                <button type="button" wire:click="logout" class="flex min-h-11 w-full items-center border-l-4 border-transparent ps-3 pe-4 text-start text-base font-medium text-slate-700 transition-colors hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900">
                    Keluar
                </button>
            </div>
        </div>
    </div>
</nav>
