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

<div x-data="{ drawerOpen: false }" @keydown.escape.window="drawerOpen = false">
    {{-- Desktop Fixed Sidebar (grouped by Information Architecture, never scrolls away) --}}
    <aside class="hidden lg:fixed lg:inset-y-0 lg:left-0 lg:z-30 lg:flex lg:w-64 lg:flex-col lg:border-r lg:border-slate-200 lg:bg-white" aria-label="Navigasi utama">
        <div class="flex h-16 shrink-0 items-center gap-3 border-b border-slate-200 px-5">
            <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center gap-2.5">
                <x-application-logo class="size-9 shrink-0" />
                <div class="leading-tight">
                    <span class="block text-sm font-semibold text-slate-900">Absensi MALAKA</span>
                    <span class="block text-xs text-slate-500">UBP Karawang</span>
                </div>
            </a>
        </div>

        <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5">
            <div>
                <p class="px-3 text-xs font-semibold text-slate-500">Utama</p>
                <div class="mt-2 space-y-1">
                    <a href="{{ route('dashboard') }}" wire:navigate @if (request()->routeIs('dashboard')) aria-current="page" @endif class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium transition-colors {{ request()->routeIs('dashboard') ? 'bg-brand-50 font-semibold text-brand-700' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                        <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5.5v-6.5h-5V21H4a1 1 0 0 1-1-1v-9.5Z" />
                        </svg>
                        <span>Beranda</span>
                    </a>

                    <a href="{{ route('check-in') }}" wire:navigate @if (request()->routeIs('check-in')) aria-current="page" @endif class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium transition-colors {{ request()->routeIs('check-in') ? 'bg-brand-50 font-semibold text-brand-700' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                        <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 7V5a1 1 0 0 1 1-1h2m10 0h2a1 1 0 0 1 1 1v2m0 10v2a1 1 0 0 1-1 1h-2M7 20H5a1 1 0 0 1-1-1v-2M9 9h2v2H9V9Zm4 0h2v2h-2V9Zm-4 4h2v2H9v-2Zm4 2h2v-2" />
                        </svg>
                        <span>Absen</span>
                    </a>

                    <a href="{{ route('history') }}" wire:navigate @if (request()->routeIs('history')) aria-current="page" @endif class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium transition-colors {{ request()->routeIs('history') ? 'bg-brand-50 font-semibold text-brand-700' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                        <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m5-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                        <span>Riwayat</span>
                    </a>
                </div>
            </div>

            @can('manage-organization')
                <div>
                    <p class="px-3 text-xs font-semibold text-slate-500">Kelola UKM</p>
                    <div class="mt-2 space-y-1">
                        <a href="{{ route('events.index') }}" wire:navigate @if (request()->routeIs('events.*')) aria-current="page" @endif class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium transition-colors {{ request()->routeIs('events.*') ? 'bg-brand-50 font-semibold text-brand-700' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                            <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 3v3m8-3v3M4 9h16M5 5h14a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Z" />
                            </svg>
                            <span>Kegiatan</span>
                        </a>

                        <a href="{{ route('reports.index') }}" wire:navigate @if (request()->routeIs('reports.*')) aria-current="page" @endif class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium transition-colors {{ request()->routeIs('reports.*') ? 'bg-brand-50 font-semibold text-brand-700' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                            <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 19h16M7 16V9m5 7V5m5 11v-4" />
                            </svg>
                            <span>Rekap</span>
                        </a>

                        <a href="{{ route('members.index') }}" wire:navigate @if (request()->routeIs('members.*')) aria-current="page" @endif class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium transition-colors {{ request()->routeIs('members.*') ? 'bg-brand-50 font-semibold text-brand-700' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                            <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 19v-1a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v1m13-11a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm5 11v-1a3.5 3.5 0 0 0-2.5-3.35M16.5 5.15a3 3 0 0 1 0 5.7" />
                            </svg>
                            <span>Anggota</span>
                        </a>

                        <a href="{{ route('divisions.index') }}" wire:navigate @if (request()->routeIs('divisions.*')) aria-current="page" @endif class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium transition-colors {{ request()->routeIs('divisions.*') ? 'bg-brand-50 font-semibold text-brand-700' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                            <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 0 1 2-2h4v6H4V6Zm10-2h4a2 2 0 0 1 2 2v4h-6V4ZM4 14h6v6H6a2 2 0 0 1-2-2v-4Zm10 0h6v4a2 2 0 0 1-2 2h-4v-6Z" />
                            </svg>
                            <span>Divisi</span>
                        </a>
                    </div>
                </div>
            @endcan

            @can('manage-system')
                <div>
                    <p class="px-3 text-xs font-semibold text-slate-500">Sistem</p>
                    <div class="mt-2 space-y-1">
                        <a href="{{ route('periods.index') }}" wire:navigate @if (request()->routeIs('periods.*')) aria-current="page" @endif class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium transition-colors {{ request()->routeIs('periods.*') ? 'bg-brand-50 font-semibold text-brand-700' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                            <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h16M4 17h10" />
                            </svg>
                            <span>Periode</span>
                        </a>

                        <a href="{{ route('settings.index') }}" wire:navigate @if (request()->routeIs('settings.*')) aria-current="page" @endif class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium transition-colors {{ request()->routeIs('settings.*') ? 'bg-brand-50 font-semibold text-brand-700' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                            <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm7.4-2.1a7.9 7.9 0 0 0 0-1.8l2-1.5-2-3.4-2.3.9a7.7 7.7 0 0 0-1.6-.9L15 3.8h-4l-.5 2.4a7.7 7.7 0 0 0-1.6.9l-2.3-.9-2 3.4 2 1.5a7.9 7.9 0 0 0 0 1.8l-2 1.5 2 3.4 2.3-.9a7.7 7.7 0 0 0 1.6.9l.5 2.4h4l.5-2.4a7.7 7.7 0 0 0 1.6-.9l2.3.9 2-3.4-2-1.5Z" />
                            </svg>
                            <span>Pengaturan</span>
                        </a>
                    </div>
                </div>
            @endcan
        </nav>

        <div class="shrink-0 border-t border-slate-200 p-3">
            <div class="rounded-lg bg-slate-50 px-3 py-2.5">
                <p class="truncate text-sm font-semibold text-slate-900" x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></p>
                <p class="truncate text-xs text-slate-600">{{ auth()->user()->nim }} &middot; {{ auth()->user()->role->label() }}</p>
            </div>

            <div class="mt-2 grid grid-cols-2 gap-1.5">
                <a href="{{ route('profile') }}" wire:navigate class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50 {{ request()->routeIs('profile') ? 'border-brand-600 text-brand-700' : '' }}">
                    Profil
                </a>
                <button type="button" wire:click="logout" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 transition-colors hover:bg-red-50 hover:text-red-700">
                    Keluar
                </button>
            </div>
        </div>
    </aside>

    {{-- Mobile & Tablet Sticky Top Bar (compact, zero horizontal overflow) --}}
    <header class="sticky top-0 z-30 flex h-14 items-center justify-between border-b border-slate-200 bg-white px-4 lg:hidden">
        <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center gap-2.5">
            <x-application-logo class="size-8 shrink-0" />
            <span class="text-sm font-semibold text-slate-900">Absensi MALAKA</span>
        </a>

        <button type="button" @click="drawerOpen = true" :aria-expanded="drawerOpen" aria-controls="mobile-drawer" class="inline-flex min-h-11 items-center gap-2 rounded-lg px-3 text-sm font-medium text-slate-700 hover:bg-slate-100">
            <svg class="size-5" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
            <span>Menu</span>
        </button>
    </header>

    {{-- Mobile & Tablet Slide-over Drawer --}}
    <div id="mobile-drawer" x-show="drawerOpen" x-cloak class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="Menu navigasi">
        <div class="fixed inset-0 bg-slate-900/50" @click="drawerOpen = false" aria-hidden="true"></div>

        <div class="relative z-10 flex h-full w-72 max-w-[85vw] flex-col bg-white shadow-xl">
            <div class="flex h-14 items-center justify-between border-b border-slate-200 px-4">
                <span class="text-sm font-semibold text-slate-900">Menu</span>
                <button type="button" @click="drawerOpen = false" class="inline-flex size-11 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100" aria-label="Tutup menu">
                    <svg class="size-5" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-4">
                <div class="space-y-1">
                    <p class="px-3 text-xs font-semibold text-slate-500">Utama</p>
                    <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" wire:navigate @click="drawerOpen = false">
                        Beranda
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('check-in')" :active="request()->routeIs('check-in')" wire:navigate @click="drawerOpen = false">
                        Absen
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('history')" :active="request()->routeIs('history')" wire:navigate @click="drawerOpen = false">
                        Riwayat
                    </x-responsive-nav-link>
                </div>

                @can('manage-organization')
                    <div class="space-y-1">
                        <p class="px-3 text-xs font-semibold text-slate-500">Kelola UKM</p>
                        <x-responsive-nav-link :href="route('events.index')" :active="request()->routeIs('events.*')" wire:navigate @click="drawerOpen = false">
                            Kegiatan
                        </x-responsive-nav-link>
                        <x-responsive-nav-link :href="route('reports.index')" :active="request()->routeIs('reports.*')" wire:navigate @click="drawerOpen = false">
                            Rekap
                        </x-responsive-nav-link>
                        <x-responsive-nav-link :href="route('members.index')" :active="request()->routeIs('members.*')" wire:navigate @click="drawerOpen = false">
                            Anggota
                        </x-responsive-nav-link>
                        <x-responsive-nav-link :href="route('divisions.index')" :active="request()->routeIs('divisions.*')" wire:navigate @click="drawerOpen = false">
                            Divisi
                        </x-responsive-nav-link>
                    </div>
                @endcan

                @can('manage-system')
                    <div class="space-y-1">
                        <p class="px-3 text-xs font-semibold text-slate-500">Sistem</p>
                        <x-responsive-nav-link :href="route('periods.index')" :active="request()->routeIs('periods.*')" wire:navigate @click="drawerOpen = false">
                            Periode
                        </x-responsive-nav-link>
                        <x-responsive-nav-link :href="route('settings.index')" :active="request()->routeIs('settings.*')" wire:navigate @click="drawerOpen = false">
                            Pengaturan
                        </x-responsive-nav-link>
                    </div>
                @endcan
            </nav>

            <div class="border-t border-slate-200 p-4">
                <p class="truncate text-sm font-semibold text-slate-900" x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></p>
                <p class="truncate text-xs text-slate-600">{{ auth()->user()->nim }} &middot; {{ auth()->user()->role->label() }}</p>
                <div class="mt-3 grid grid-cols-2 gap-2">
                    <a href="{{ route('profile') }}" wire:navigate @click="drawerOpen = false" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700">
                        Profil
                    </a>
                    <button type="button" wire:click="logout" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-red-700">
                        Keluar
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Mobile & Tablet Fixed Bottom Navigation (touch-first, 4 primary items with icons + labels) --}}
    <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white lg:hidden" aria-label="Navigasi cepat">
        <div class="mx-auto grid h-16 max-w-md grid-cols-4">
            <a href="{{ route('dashboard') }}" wire:navigate class="flex flex-col items-center justify-center gap-1 text-xs font-medium {{ request()->routeIs('dashboard') ? 'font-semibold text-brand-600' : 'text-slate-600' }}">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5.5v-6.5h-5V21H4a1 1 0 0 1-1-1v-9.5Z" />
                </svg>
                <span>Beranda</span>
            </a>

            <a href="{{ route('check-in') }}" wire:navigate class="flex flex-col items-center justify-center gap-1 text-xs font-medium {{ request()->routeIs('check-in') ? 'font-semibold text-brand-600' : 'text-slate-600' }}">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 7V5a1 1 0 0 1 1-1h2m10 0h2a1 1 0 0 1 1 1v2m0 10v2a1 1 0 0 1-1 1h-2M7 20H5a1 1 0 0 1-1-1v-2M9 9h2v2H9V9Zm4 0h2v2h-2V9Zm-4 4h2v2H9v-2Zm4 2h2v-2" />
                </svg>
                <span>Absen</span>
            </a>

            @can('manage-organization')
                <a href="{{ route('events.index') }}" wire:navigate class="flex flex-col items-center justify-center gap-1 text-xs font-medium {{ request()->routeIs('events.*') ? 'font-semibold text-brand-600' : 'text-slate-600' }}">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 3v3m8-3v3M4 9h16M5 5h14a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Z" />
                    </svg>
                    <span>Kegiatan</span>
                </a>
            @else
                <a href="{{ route('history') }}" wire:navigate class="flex flex-col items-center justify-center gap-1 text-xs font-medium {{ request()->routeIs('history') ? 'font-semibold text-brand-600' : 'text-slate-600' }}">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m5-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                    <span>Riwayat</span>
                </a>
            @endcan

            <a href="{{ route('profile') }}" wire:navigate class="flex flex-col items-center justify-center gap-1 text-xs font-medium {{ request()->routeIs('profile') ? 'font-semibold text-brand-600' : 'text-slate-600' }}">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 8a7 7 0 0 1 14 0" />
                </svg>
                <span>Profil</span>
            </a>
        </div>
    </nav>
</div>
