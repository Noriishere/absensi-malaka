<?php

use App\Models\Division;
use App\Models\Period;
use App\Services\AttendanceRecapService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] #[Title('Rekap Kehadiran')] class extends Component
{
    #[Url(except: '')]
    public string $periodId = '';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    #[Url(except: '')]
    public string $divisionId = '';

    public function mount(): void
    {
        Gate::authorize('manage-organization');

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
    public function divisions()
    {
        return Division::query()->orderBy('name')->orderBy('id')->get();
    }

    #[Computed]
    public function selectedPeriod(): ?Period
    {
        return ctype_digit($this->periodId)
            ? $this->periods->firstWhere('id', (int) $this->periodId)
            : null;
    }

    #[Computed]
    public function matrix(): array
    {
        $fromDate = $this->from !== '' ? Carbon::parse($this->from) : null;
        $toDate = $this->to !== '' ? Carbon::parse($this->to) : null;
        $division = ctype_digit($this->divisionId) ? (int) $this->divisionId : null;

        return app(AttendanceRecapService::class)->forPeriod(
            $this->selectedPeriod,
            $fromDate,
            $toDate,
            $division,
        );
    }

    #[Computed]
    public function exportQuery(): array
    {
        return array_filter([
            'period_id' => $this->periodId,
            'from' => $this->from,
            'to' => $this->to,
            'division_id' => $this->divisionId,
        ], fn (string $value): bool => $value !== '');
    }
}; ?>

<div>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-slate-900">Rekap kehadiran</h1>
                <p class="mt-1 text-sm text-slate-600">Matriks kehadiran anggota per periode atau rentang tanggal.</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('reports.export.excel', $this->exportQuery) }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Ekspor Excel (.xlsx)
                </a>
                <a href="{{ route('reports.export.pdf', $this->exportQuery) }}" class="inline-flex min-h-11 items-center rounded-lg bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700">
                    Ekspor PDF
                </a>
            </div>
        </div>
    </x-slot>

    <div class="rounded-xl border border-slate-200 bg-white">
        <div class="border-b border-slate-200 p-4 sm:p-5">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <x-input-label for="report-period" value="Periode" />
                    <select wire:model.live="periodId" id="report-period" class="min-h-11 mt-1 block w-full rounded-lg border-slate-300 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/30">
                        <option value="">Semua periode</option>
                        @foreach ($this->periods as $period)
                            <option value="{{ $period->id }}">{{ $period->name }}{{ $period->is_active ? ' (Aktif)' : '' }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <x-input-label for="report-division" value="Divisi" />
                    <select wire:model.live="divisionId" id="report-division" class="min-h-11 mt-1 block w-full rounded-lg border-slate-300 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/30">
                        <option value="">Semua divisi</option>
                        @foreach ($this->divisions as $division)
                            <option value="{{ $division->id }}">{{ $division->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <x-input-label for="report-from" value="Dari tanggal" />
                    <x-text-input wire:model.live="from" id="report-from" type="date" class="mt-1 block w-full" />
                </div>

                <div>
                    <x-input-label for="report-to" value="Sampai tanggal" />
                    <x-text-input wire:model.live="to" id="report-to" type="date" class="mt-1 block w-full" />
                </div>
            </div>
        </div>

        <div wire:loading.flex wire:target="periodId,divisionId,from,to" class="items-center justify-center border-b border-slate-100 bg-slate-50 px-4 py-2 text-xs text-slate-600">
            Menghitung rekap kehadiran...
        </div>

        @if ($this->matrix['events']->isEmpty())
            <div class="px-6 py-12 text-center">
                <p class="text-base font-medium text-slate-900">Belum ada kegiatan pada filter ini.</p>
                <p class="mt-1 text-sm text-slate-600">Pilih periode atau rentang tanggal lain untuk menampilkan rekap kehadiran.</p>
            </div>
        @elseif ($this->matrix['rows']->isEmpty())
            <div class="px-6 py-12 text-center">
                <p class="text-base font-medium text-slate-900">Tidak ada anggota aktif pada divisi ini.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600">
                        <tr>
                            <th scope="col" class="px-4 py-3.5">Anggota</th>
                            <th scope="col" class="px-4 py-3.5">Divisi</th>
                            @foreach ($this->matrix['events'] as $event)
                                <th scope="col" class="px-3 py-3.5 text-center" title="{{ $event->name }}">
                                    <span class="block max-w-28 truncate">{{ $event->name }}</span>
                                    <span class="font-normal text-slate-500">{{ $event->check_in_opens_at->format('d/m') }}</span>
                                </th>
                            @endforeach
                            <th scope="col" class="px-3 py-3.5 text-center">Hadir</th>
                            <th scope="col" class="px-3 py-3.5 text-center">%</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($this->matrix['rows'] as $row)
                            <tr wire:key="recap-user-{{ $row['user']->id }}" class="hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-4 py-3">
                                    <p class="font-medium text-slate-900">{{ $row['user']->name }}</p>
                                    <p class="text-xs text-slate-600">{{ $row['user']->nim }}</p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $row['user']->division?->name ?? '-' }}</td>
                                @foreach ($this->matrix['events'] as $event)
                                    @php
                                        $status = $row['statuses'][$event->id] ?? null;
                                    @endphp
                                    <td class="whitespace-nowrap px-3 py-3 text-center">
                                        @if ($status)
                                            <span class="inline-flex rounded px-2 py-0.5 text-xs font-medium {{ $status->badgeClasses() }}">
                                                {{ $status->label() }}
                                            </span>
                                        @else
                                            <span class="text-xs text-slate-400">-</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="whitespace-nowrap px-3 py-3 text-center font-medium tabular-nums text-slate-900">
                                    {{ $row['present_total'] }}/{{ $this->matrix['events']->count() }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-3 text-center font-semibold tabular-nums text-brand-700">
                                    {{ $row['percentage'] }}%
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
