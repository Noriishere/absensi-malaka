<?php

use App\Enums\AttendanceMethod;
use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Division;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] #[Title('Daftar Hadir Kegiatan')] class extends Component
{
    public Event $event;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $divisionFilter = '';

    #[Url(except: '')]
    public string $statusFilter = '';

    public ?int $correctingUserId = null;

    public string $correctingUserName = '';

    public string $correctingUserNim = '';

    public string $correctionStatus = 'hadir';

    public string $correctionNote = '';

    public function mount(Event $event): void
    {
        Gate::authorize('update', $event);

        $this->event = $event->load(['period', 'division']);
    }

    #[Computed]
    public function divisions()
    {
        return Division::query()->orderBy('name')->orderBy('id')->get();
    }

    #[Computed]
    public function rows()
    {
        $attendances = Attendance::query()
            ->with('editor:id,name')
            ->where('event_id', $this->event->id)
            ->get()
            ->keyBy('user_id');

        $members = User::query()
            ->with('division')
            ->where('is_active', true)
            ->when($this->search !== '', function ($query): void {
                $term = '%'.trim($this->search).'%';
                $query->where(function ($subQuery) use ($term): void {
                    $subQuery->where('name', 'like', $term)
                        ->orWhere('nim', 'like', $term);
                });
            })
            ->when($this->divisionFilter === 'none', fn ($query) => $query->whereNull('division_id'))
            ->when(ctype_digit($this->divisionFilter), fn ($query) => $query->where('division_id', (int) $this->divisionFilter))
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        $rows = $members->map(function (User $member) use ($attendances): array {
            /** @var ?Attendance $attendance */
            $attendance = $attendances->get($member->id);

            return [
                'user' => $member,
                'attendance' => $attendance,
                'status' => $attendance?->status,
            ];
        });

        if ($this->statusFilter === 'belum') {
            return $rows->filter(fn (array $row): bool => $row['attendance'] === null)->values();
        }

        if ($this->statusFilter !== '' && AttendanceStatus::tryFrom($this->statusFilter) !== null) {
            return $rows->filter(fn (array $row): bool => $row['status']?->value === $this->statusFilter)->values();
        }

        return $rows;
    }

    #[Computed]
    public function summary(): array
    {
        $counts = Attendance::query()
            ->selectRaw('status, count(*) as total')
            ->where('event_id', $this->event->id)
            ->groupBy('status')
            ->pluck('total', 'status');

        $activeMembers = User::query()->where('is_active', true)->count();
        $recorded = (int) $counts->sum();

        return [
            'hadir' => (int) ($counts[AttendanceStatus::Present->value] ?? 0),
            'terlambat' => (int) ($counts[AttendanceStatus::Late->value] ?? 0),
            'izin' => (int) ($counts[AttendanceStatus::Excused->value] ?? 0),
            'sakit' => (int) ($counts[AttendanceStatus::Sick->value] ?? 0),
            'alpa' => (int) ($counts[AttendanceStatus::Absent->value] ?? 0),
            'belum' => max(0, $activeMembers - $recorded),
        ];
    }

    public function openCorrection(int $userId): void
    {
        Gate::authorize('update', $this->event);

        $member = User::query()->findOrFail($userId);
        $existing = Attendance::query()
            ->where('event_id', $this->event->id)
            ->where('user_id', $member->id)
            ->first();

        $this->resetValidation();
        $this->correctingUserId = $member->id;
        $this->correctingUserName = $member->name;
        $this->correctingUserNim = $member->nim;
        $this->correctionStatus = $existing?->status?->value ?? AttendanceStatus::Present->value;
        $this->correctionNote = $existing?->note ?? '';

        $this->dispatch('open-modal', 'attendance-correction');
    }

    public function saveCorrection(): void
    {
        Gate::authorize('update', $this->event);

        if (! $this->correctingUserId) {
            return;
        }

        $validated = $this->validate([
            'correctionStatus' => ['required', Rule::enum(AttendanceStatus::class)],
            'correctionNote' => ['nullable', 'string', 'max:255'],
        ], [], [
            'correctionStatus' => 'status kehadiran',
            'correctionNote' => 'catatan',
        ]);

        $status = AttendanceStatus::from($validated['correctionStatus']);
        $note = trim($validated['correctionNote'] ?? '') ?: null;
        $attributes = [
            'event_id' => $this->event->id,
            'user_id' => $this->correctingUserId,
        ];

        $writeCorrection = function () use ($attributes, $status, $note): void {
            DB::transaction(function () use ($attributes, $status, $note): void {
                $existing = Attendance::query()
                    ->where($attributes)
                    ->lockForUpdate()
                    ->first();

                $checkedInAt = $existing?->checked_in_at;
                if (! $checkedInAt && in_array($status, [AttendanceStatus::Present, AttendanceStatus::Late], true)) {
                    $checkedInAt = now();
                }

                $values = [
                    'status' => $status,
                    'method' => AttendanceMethod::Manual,
                    'checked_in_at' => $checkedInAt,
                    'note' => $note,
                    'updated_by' => Auth::id(),
                ];

                if ($existing) {
                    $existing->update($values);
                } else {
                    Attendance::query()->create(array_merge($attributes, $values));
                }
            });
        };

        try {
            $writeCorrection();
        } catch (UniqueConstraintViolationException) {
            // A concurrent QR check-in inserted the row between our read and insert; retry as update.
            $writeCorrection();
        }

        $this->dispatch('close-modal', 'attendance-correction');
        session()->flash('status', "Status kehadiran {$this->correctingUserName} diperbarui.");
        unset($this->rows, $this->summary);
    }
}; ?>

<div>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-sm text-slate-600">
                    <a href="{{ route('events.index') }}" wire:navigate class="font-medium text-brand-700 hover:underline">Kegiatan</a>
                    <span aria-hidden="true">/</span>
                    <span class="text-slate-900">Daftar hadir</span>
                </nav>
                <h1 class="mt-1 text-2xl font-semibold text-slate-900">{{ $event->name }}</h1>
                <p class="mt-0.5 text-sm text-slate-600">
                    {{ $event->check_in_opens_at->translatedFormat('l, j F Y H:i') }} &middot; {{ $event->location }} &middot; Periode {{ $event->period->name }}
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('events.export.excel', $event) }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Ekspor Excel
                </a>
                <a href="{{ route('events.export.pdf', $event) }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Ekspor PDF
                </a>
                @if (! $event->isArchived())
                    <a href="{{ route('events.qr', $event) }}" wire:navigate class="inline-flex min-h-11 items-center rounded-lg bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700">
                        Tampilkan QR
                    </a>
                @endif
            </div>
        </div>
    </x-slot>

    <x-auth-session-status class="mb-6" :status="session('status')" />

    <dl class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <dt class="text-xs font-medium text-slate-600">Hadir</dt>
            <dd class="mt-1 text-2xl font-semibold tabular-nums text-emerald-700">{{ $this->summary['hadir'] }}</dd>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <dt class="text-xs font-medium text-slate-600">Terlambat</dt>
            <dd class="mt-1 text-2xl font-semibold tabular-nums text-amber-700">{{ $this->summary['terlambat'] }}</dd>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <dt class="text-xs font-medium text-slate-600">Izin</dt>
            <dd class="mt-1 text-2xl font-semibold tabular-nums text-brand-700">{{ $this->summary['izin'] }}</dd>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <dt class="text-xs font-medium text-slate-600">Sakit</dt>
            <dd class="mt-1 text-2xl font-semibold tabular-nums text-slate-700">{{ $this->summary['sakit'] }}</dd>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <dt class="text-xs font-medium text-slate-600">Alpa</dt>
            <dd class="mt-1 text-2xl font-semibold tabular-nums text-red-700">{{ $this->summary['alpa'] }}</dd>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <dt class="text-xs font-medium text-slate-600">Belum absen</dt>
            <dd class="mt-1 text-2xl font-semibold tabular-nums text-slate-900">{{ $this->summary['belum'] }}</dd>
        </div>
    </dl>

    <div class="rounded-xl border border-slate-200 bg-white">
        <div class="border-b border-slate-200 p-4 sm:p-5">
            <div class="grid gap-3 sm:grid-cols-3">
                <div>
                    <label for="att-search" class="sr-only">Cari anggota</label>
                    <x-text-input wire:model.live.debounce.300ms="search" id="att-search" type="search" class="block w-full" placeholder="Cari nama atau NIM..." />
                </div>

                <div>
                    <label for="att-division" class="sr-only">Filter divisi</label>
                    <select wire:model.live="divisionFilter" id="att-division" class="min-h-11 block w-full rounded-lg border-slate-300 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/30">
                        <option value="">Semua divisi</option>
                        <option value="none">Tanpa divisi</option>
                        @foreach ($this->divisions as $division)
                            <option value="{{ $division->id }}">{{ $division->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="att-status" class="sr-only">Filter status</label>
                    <select wire:model.live="statusFilter" id="att-status" class="min-h-11 block w-full rounded-lg border-slate-300 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/30">
                        <option value="">Semua status</option>
                        @foreach (AttendanceStatus::cases() as $statusCase)
                            <option value="{{ $statusCase->value }}">{{ $statusCase->label() }}</option>
                        @endforeach
                        <option value="belum">Belum absen</option>
                    </select>
                </div>
            </div>
        </div>

        @if ($this->rows->isEmpty())
            <div class="px-6 py-12 text-center">
                <p class="text-base font-medium text-slate-900">Tidak ada anggota yang cocok dengan filter.</p>
                <p class="mt-1 text-sm text-slate-600">Ubah pencarian atau filter divisi dan status untuk melihat daftar hadir.</p>
            </div>
        @else
            {{-- Mobile Card Layout --}}
            <div class="divide-y divide-slate-100 md:hidden">
                @foreach ($this->rows as $row)
                    @php
                        $member = $row['user'];
                        $attendance = $row['attendance'];
                    @endphp
                    <article wire:key="att-card-{{ $member->id }}" class="space-y-2.5 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-semibold text-slate-900">{{ $member->name }}</p>
                                <p class="text-xs text-slate-600">{{ $member->nim }} &middot; {{ $member->division?->name ?? 'Tanpa divisi' }}</p>
                            </div>
                            @if ($attendance)
                                <span class="inline-flex shrink-0 rounded-md px-2.5 py-1 text-xs font-medium {{ $attendance->status->badgeClasses() }}">
                                    {{ $attendance->status->label() }}
                                </span>
                            @else
                                <span class="inline-flex shrink-0 rounded-md bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                                    Belum absen
                                </span>
                            @endif
                        </div>

                        <div class="flex items-center justify-between gap-3 text-xs text-slate-600">
                            <div>
                                @if ($attendance)
                                    <span>{{ $attendance->checked_in_at?->translatedFormat('H:i') ?? '-' }} &middot; {{ $attendance->method->label() }}</span>
                                @else
                                    <span>Belum tercatat</span>
                                @endif
                            </div>

                            <button type="button" wire:click="openCorrection({{ $member->id }})" class="inline-flex min-h-11 items-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-brand-700 hover:bg-brand-50">
                                Koreksi
                            </button>
                        </div>

                        @if ($attendance?->note || $attendance?->editor)
                            <p class="text-xs text-slate-600">
                                @if ($attendance?->note)
                                    <span class="text-slate-800">{{ $attendance->note }}</span>
                                @endif
                                @if ($attendance?->editor)
                                    <span>(Diubah oleh {{ $attendance->editor->name }})</span>
                                @endif
                            </p>
                        @endif
                    </article>
                @endforeach
            </div>

            {{-- Desktop Table Layout --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-3.5">Anggota</th>
                            <th scope="col" class="px-5 py-3.5">Divisi</th>
                            <th scope="col" class="px-5 py-3.5">Status</th>
                            <th scope="col" class="px-5 py-3.5">Waktu &amp; Metode</th>
                            <th scope="col" class="px-5 py-3.5">Catatan / Koreksi</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($this->rows as $row)
                            @php
                                $member = $row['user'];
                                $attendance = $row['attendance'];
                            @endphp
                            <tr wire:key="att-user-{{ $member->id }}" class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5">
                                    <p class="font-medium text-slate-900">{{ $member->name }}</p>
                                    <p class="text-xs text-slate-600">{{ $member->nim }}</p>
                                </td>
                                <td class="px-5 py-3.5 text-slate-700">{{ $member->division?->name ?? '-' }}</td>
                                <td class="px-5 py-3.5">
                                    @if ($attendance)
                                        <span class="inline-flex rounded-md px-2.5 py-1 text-xs font-medium {{ $attendance->status->badgeClasses() }}">
                                            {{ $attendance->status->label() }}
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-md bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                                            Belum absen
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-slate-700">
                                    @if ($attendance)
                                        <p>{{ $attendance->checked_in_at?->translatedFormat('H:i') ?? '-' }}</p>
                                        <p class="text-xs text-slate-500">{{ $attendance->method->label() }}</p>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-xs text-slate-600">
                                    @if ($attendance?->note)
                                        <p class="text-slate-800">{{ $attendance->note }}</p>
                                    @endif
                                    @if ($attendance?->editor)
                                        <p>Diubah oleh {{ $attendance->editor->name }} ({{ $attendance->updated_at->translatedFormat('j M, H:i') }})</p>
                                    @elseif (! $attendance?->note)
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <button type="button" wire:click="openCorrection({{ $member->id }})" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-brand-700 hover:bg-brand-50">
                                        Koreksi
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <x-modal name="attendance-correction" maxWidth="md" focusable>
        <form wire:submit="saveCorrection" class="p-6">
            <h2 class="text-lg font-semibold text-slate-900">Koreksi status kehadiran</h2>
            <p class="mt-1 text-sm text-slate-600">
                {{ $correctingUserName }} ({{ $correctingUserNim }})
            </p>

            <div class="mt-5 space-y-4">
                <div>
                    <x-input-label for="correction-status" value="Status kehadiran" />
                    <select wire:model="correctionStatus" id="correction-status" class="min-h-11 mt-1.5 block w-full rounded-lg border-slate-300 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/30">
                        @foreach (AttendanceStatus::cases() as $statusCase)
                            <option value="{{ $statusCase->value }}">{{ $statusCase->label() }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('correctionStatus')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="correction-note" value="Catatan (opsional)" />
                    <x-text-input wire:model="correctionNote" id="correction-note" type="text" class="mt-1.5 block w-full" placeholder="Contoh: Izin kuliah praktikum" />
                    <x-input-error :messages="$errors->get('correctionNote')" class="mt-2" />
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close-modal', 'attendance-correction')">
                    Batal
                </x-secondary-button>
                <x-primary-button wire:loading.attr="disabled" wire:target="saveCorrection">
                    Simpan koreksi
                </x-primary-button>
            </div>
        </form>
    </x-modal>
</div>
