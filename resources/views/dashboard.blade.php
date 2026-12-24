<x-app-layout>
    <x-slot name="title">Beranda</x-slot>

    <x-slot name="header">
        <p class="text-sm text-slate-600">{{ now()->translatedFormat('l, j F Y') }}</p>
        <h1 class="mt-1 text-2xl font-semibold text-slate-900">Halo, {{ $user->name }}</h1>
    </x-slot>

    <div class="grid gap-6 lg:grid-cols-[2fr_1fr]">
        <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-8" aria-labelledby="attendance-heading">
            <h2 id="attendance-heading" class="text-lg font-semibold text-slate-900">Absensi kegiatan</h2>
            <p class="mt-2 max-w-prose text-sm text-slate-600">
                Sedang mengikuti kegiatan UKM MALAKA? Scan QR di layar BPH atau masukkan kode 6 karakter untuk mencatat kehadiranmu.
            </p>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('check-in') }}" wire:navigate class="inline-flex min-h-11 items-center justify-center rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-700">
                    Absen sekarang
                </a>
                <a href="{{ route('history') }}" wire:navigate class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50">
                    Lihat riwayat
                </a>
            </div>

            @if ($activePeriod)
                <div class="mt-6 border-t border-slate-100 pt-5 text-sm text-slate-600">
                    Periode <span class="font-medium text-slate-900">{{ $activePeriod->name }}</span>:
                    kamu hadir di <span class="font-semibold text-slate-900">{{ $summary['attended_count'] }} dari {{ $summary['total_events'] }}</span> kegiatan
                    (<span class="font-semibold text-brand-700">{{ $summary['percentage'] }}%</span>).
                </div>
            @endif
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="account-heading">
            <h2 id="account-heading" class="text-sm font-semibold text-slate-900">Akun kamu</h2>
            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-600">NIM</dt>
                    <dd class="font-medium text-slate-900">{{ $user->nim }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-600">Divisi</dt>
                    <dd class="text-end font-medium text-slate-900">{{ $user->division?->name ?? 'Belum ditentukan' }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-600">Peran</dt>
                    <dd class="font-medium text-slate-900">{{ $user->role->label() }}</dd>
                </div>
            </dl>
        </section>
    </div>
</x-app-layout>
