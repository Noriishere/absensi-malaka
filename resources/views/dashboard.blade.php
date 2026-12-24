<x-app-layout>
    <x-slot name="title">Beranda</x-slot>

    <x-slot name="header">
        <p class="text-sm text-slate-600">{{ now()->translatedFormat('l, j F Y') }}</p>
        <h1 class="mt-1 text-2xl font-semibold text-slate-900">Halo, {{ $user->name }}</h1>
    </x-slot>

    <div class="space-y-6">
        {{-- Level 1: Primary Task Focus (live check-in events or immediate next step) --}}
        @if ($openEvents->isNotEmpty())
            <section class="rounded-xl border border-brand-200 bg-white p-5 sm:p-6" aria-labelledby="live-events-heading">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="live-events-heading" class="text-lg font-semibold text-slate-900">Absen sedang dibuka</h2>
                    <span class="inline-flex rounded-md bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800 ring-1 ring-emerald-600/20">
                        {{ $openEvents->count() }} kegiatan aktif
                    </span>
                </div>

                <div class="mt-4 divide-y divide-slate-100">
                    @foreach ($openEvents as $event)
                        @php
                            $myAttendance = $myOpenAttendances->get($event->id);
                        @endphp
                        <div class="flex flex-col gap-4 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-base font-semibold text-slate-900">{{ $event->name }}</p>
                                <p class="mt-0.5 text-sm text-slate-600">
                                    {{ $event->location }} &middot; Tutup pukul {{ $event->check_in_closes_at->translatedFormat('H:i') }} WIB
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                @if ($myAttendance)
                                    <span class="inline-flex min-h-11 items-center rounded-lg bg-emerald-50 px-4 text-sm font-semibold text-emerald-800 ring-1 ring-emerald-600/20">
                                        Sudah tercatat {{ $myAttendance->status->label() }} ({{ $myAttendance->checked_in_at?->translatedFormat('H:i') }})
                                    </span>
                                @else
                                    <a href="{{ route('check-in') }}" wire:navigate class="inline-flex min-h-11 items-center justify-center rounded-lg bg-brand-600 px-5 text-sm font-semibold text-white transition-colors hover:bg-brand-700">
                                        Absen sekarang
                                    </a>
                                @endif

                                @can('manage-organization')
                                    <a href="{{ route('events.qr', $event) }}" wire:navigate class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                        Tampilkan QR
                                    </a>
                                @endcan
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @else
            <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-8" aria-labelledby="attendance-heading">
                <h2 id="attendance-heading" class="text-lg font-semibold text-slate-900">Absensi kegiatan</h2>

                @if ($upcomingEvent)
                    <p class="mt-2 text-sm text-slate-700">
                        Kegiatan berikutnya: <span class="font-semibold text-slate-900">{{ $upcomingEvent->name }}</span>
                        ({{ $upcomingEvent->check_in_opens_at->translatedFormat('l, j M Y H:i') }} WIB di {{ $upcomingEvent->location }}).
                    </p>
                @else
                    <p class="mt-2 max-w-prose text-sm text-slate-600">
                        Belum ada sesi absen yang sedang dibuka saat ini. Kamu tetap bisa membuka halaman absen jika BPH baru saja membuka QR.
                    </p>
                @endif

                <div class="mt-5 flex flex-wrap gap-3">
                    <a href="{{ route('check-in') }}" wire:navigate class="inline-flex min-h-11 items-center justify-center rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-700">
                        Absen sekarang
                    </a>
                    <a href="{{ route('history') }}" wire:navigate class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50">
                        Lihat riwayat
                    </a>
                </div>
            </section>
        @endif

        {{-- Level 2 & 3: Supporting Attendance Progress + Account Details --}}
        <div class="grid gap-6 md:grid-cols-2">
            <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="progress-heading">
                <div class="flex items-center justify-between gap-4">
                    <h2 id="progress-heading" class="text-sm font-semibold text-slate-900">
                        Kehadiran {{ $activePeriod ? 'Periode '.$activePeriod->name : '' }}
                    </h2>
                    <a href="{{ route('history') }}" wire:navigate class="text-xs font-semibold text-brand-700 hover:underline">
                        Lihat detail
                    </a>
                </div>

                @if ($activePeriod)
                    <div class="mt-4 flex items-baseline gap-2">
                        <span class="text-3xl font-semibold tabular-nums text-brand-700">{{ $summary['percentage'] }}%</span>
                        <span class="text-sm text-slate-600">
                            ({{ $summary['attended_count'] }} dari {{ $summary['total_events'] }} kegiatan)
                        </span>
                    </div>

                    <div class="mt-3 h-2.5 w-full overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuenow="{{ $summary['percentage'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Persentase kehadiran">
                        <div class="h-full rounded-full bg-brand-600" style="width: {{ min(100, $summary['percentage']) }}%"></div>
                    </div>
                @else
                    <p class="mt-3 text-sm text-slate-600">Belum ada periode kepengurusan aktif.</p>
                @endif
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="account-heading">
                <div class="flex items-center justify-between gap-4">
                    <h2 id="account-heading" class="text-sm font-semibold text-slate-900">Akun kamu</h2>
                    <a href="{{ route('profile') }}" wire:navigate class="text-xs font-semibold text-brand-700 hover:underline">
                        Ubah profil
                    </a>
                </div>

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
    </div>
</x-app-layout>
