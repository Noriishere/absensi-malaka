<?php

use App\Models\Period;
use App\Services\AttendanceRecapService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] #[Title('Riwayat Kehadiran')] class extends Component
{
    #[Url(except: '')]
    public string $periodId = '';

    public function mount(): void
    {
        if ($this->periodId === '') {
            $active = Period::query()->active()->first();
            if ($active) {
                $this->periodId = (string) $active->id;
            }
        }
    }

    #[Computed]
    public function periods()
    {
        return Period::query()
            ->orderByDesc('is_active')
            ->orderByDesc('starts_on')
            ->orderByDesc('id')
            ->get();
    }

    #[Computed]
    public function selectedPeriod(): ?Period
    {
        if (ctype_digit($this->periodId)) {
            return $this->periods->firstWhere('id', (int) $this->periodId);
        }

        return $this->periods->firstWhere('is_active', true);
    }

    #[Computed]
    public function recap(): array
    {
        return app(AttendanceRecapService::class)->forMember(Auth::user(), $this->selectedPeriod);
    }
}; ?>

<div>
    <header class="mb-6 flex flex-col gap-4 sm:mb-8 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Riwayat kehadiran</h1>
            <p class="mt-1 text-sm text-slate-600">Catatan kehadiran kamu pada kegiatan UKM MALAKA.</p>
        </div>

        @if ($this->periods->isNotEmpty())
            <div>
                <label for="history-period" class="sr-only">Pilih periode</label>
                <select wire:model.live="periodId" id="history-period" class="min-h-11 rounded-lg border-slate-300 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/30">
                    @foreach ($this->periods as $period)
                        <option value="{{ $period->id }}">Periode {{ $period->name }}{{ $period->is_active ? ' (Aktif)' : '' }}</option>
                    @endforeach
                </select>
            </div>
        @endif
    </header>

    @if (! $this->selectedPeriod)
        <div class="rounded-xl border border-slate-200 bg-white px-6 py-12 text-center">
            <p class="text-base font-medium text-slate-900">Belum ada periode kepengurusan aktif.</p>
            <p class="mt-1 text-sm text-slate-600">Riwayat kehadiran akan tampil begitu periode dan kegiatan dibuka oleh BPH.</p>
        </div>
    @else
        <div class="mb-6 grid gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <p class="text-xs font-medium text-slate-600">Persentase kehadiran</p>
                <p class="mt-1 text-3xl font-semibold tabular-nums text-brand-700">{{ $this->recap['percentage'] }}%</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <p class="text-xs font-medium text-slate-600">Kegiatan dihadiri</p>
                <p class="mt-1 text-3xl font-semibold tabular-nums text-slate-900">{{ $this->recap['attended_count'] }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <p class="text-xs font-medium text-slate-600">Total kegiatan periode {{ $this->selectedPeriod->name }}</p>
                <p class="mt-1 text-3xl font-semibold tabular-nums text-slate-900">{{ $this->recap['total_events'] }}</p>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white">
            @if ($this->recap['events']->isEmpty())
                <div class="px-6 py-12 text-center">
                    <p class="text-base font-medium text-slate-900">Belum ada kegiatan pada periode ini.</p>
                    <p class="mt-1 text-sm text-slate-600">Daftar kegiatan dan status kehadiranmu akan muncul di sini.</p>
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($this->recap['events'] as $item)
                        @php
                            $event = $item['event'];
                            $attendance = $item['attendance'];
                        @endphp
                        <div wire:key="history-event-{{ $event->id }}" class="flex flex-col gap-2 p-5 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="font-medium text-slate-900">{{ $event->name }}</p>
                                <p class="mt-0.5 text-xs text-slate-600">
                                    {{ $event->check_in_opens_at->translatedFormat('l, j M Y H:i') }} &middot; {{ $event->location }}
                                </p>
                                @if ($attendance?->note)
                                    <p class="mt-1 text-xs text-slate-600">Catatan: {{ $attendance->note }}</p>
                                @endif
                            </div>

                            <div class="flex items-center gap-3">
                                @if ($attendance?->checked_in_at)
                                    <span class="text-xs tabular-nums text-slate-600">
                                        {{ $attendance->checked_in_at->translatedFormat('H:i') }} WIB
                                    </span>
                                @endif

                                @if ($attendance)
                                    <span class="inline-flex rounded-md px-2.5 py-1 text-xs font-medium {{ $attendance->status->badgeClasses() }}">
                                        {{ $attendance->status->label() }}
                                    </span>
                                @else
                                    <span class="inline-flex rounded-md bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                                        Tidak hadir
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif
</div>
