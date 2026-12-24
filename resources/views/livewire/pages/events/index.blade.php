<?php

use App\Enums\EventStatus;
use App\Models\Division;
use App\Models\Event;
use App\Models\Period;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app')] #[Title('Kegiatan')] class extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $periodFilter = '';

    #[Url(except: '')]
    public string $statusFilter = '';

    #[Url(except: 'active')]
    public string $archiveFilter = 'active';

    public ?int $editingId = null;

    public string $name = '';

    public string $description = '';

    public string $location = '';

    public string $division_id = '';

    public string $check_in_opens_at = '';

    public string $check_in_closes_at = '';

    public string $late_after = '';

    public ?int $deletingId = null;

    public string $deletingName = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', Event::class);

        if ($this->periodFilter === '') {
            $activePeriod = Period::query()->active()->first();
            if ($activePeriod) {
                $this->periodFilter = (string) $activePeriod->id;
            }
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedPeriodFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedArchiveFilter(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function activePeriod(): ?Period
    {
        return Period::query()->active()->first();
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
    public function events()
    {
        $now = now();

        return Event::query()
            ->with(['period', 'division'])
            ->withCount('attendances')
            ->when($this->archiveFilter === 'active', fn ($query) => $query->active())
            ->when($this->archiveFilter === 'archived', fn ($query) => $query->archived())
            ->when(ctype_digit($this->periodFilter), fn ($query) => $query->where('period_id', (int) $this->periodFilter))
            ->when($this->search !== '', function ($query): void {
                $term = '%'.trim($this->search).'%';
                $query->where(function ($subQuery) use ($term): void {
                    $subQuery->where('name', 'like', $term)
                        ->orWhere('location', 'like', $term);
                });
            })
            ->when($this->statusFilter === EventStatus::Upcoming->value, fn ($query) => $query->where('check_in_opens_at', '>', $now))
            ->when($this->statusFilter === EventStatus::Open->value, fn ($query) => $query->where('check_in_opens_at', '<=', $now)->where('check_in_closes_at', '>=', $now))
            ->when($this->statusFilter === EventStatus::Closed->value, fn ($query) => $query->where('check_in_closes_at', '<', $now))
            ->orderByDesc('check_in_opens_at')
            ->orderByDesc('id')
            ->paginate(12);
    }

    public function openCreate(): void
    {
        Gate::authorize('create', Event::class);

        if (! $this->activePeriod) {
            session()->flash('error', 'Belum ada periode kepengurusan aktif. Minta Super Admin mengaktifkan periode terlebih dahulu.');

            return;
        }

        $this->resetValidation();
        $this->editingId = null;
        $this->name = '';
        $this->description = '';
        $this->location = '';
        $this->division_id = '';

        $defaultOpen = now()->addHour()->startOfHour();
        $this->check_in_opens_at = $defaultOpen->format('Y-m-d\TH:i');
        $this->check_in_closes_at = $defaultOpen->copy()->addHours(2)->format('Y-m-d\TH:i');
        $this->late_after = $defaultOpen->copy()->addMinutes(15)->format('Y-m-d\TH:i');

        $this->dispatch('open-modal', 'event-form');
    }

    public function openEdit(int $eventId): void
    {
        $event = Event::query()->findOrFail($eventId);

        Gate::authorize('update', $event);

        $this->resetValidation();
        $this->editingId = $event->id;
        $this->name = $event->name;
        $this->description = $event->description ?? '';
        $this->location = $event->location;
        $this->division_id = $event->division_id ? (string) $event->division_id : '';
        $this->check_in_opens_at = $event->check_in_opens_at->format('Y-m-d\TH:i');
        $this->check_in_closes_at = $event->check_in_closes_at->format('Y-m-d\TH:i');
        $this->late_after = $event->late_after ? $event->late_after->format('Y-m-d\TH:i') : '';

        $this->dispatch('open-modal', 'event-form');
    }

    public function save(): void
    {
        $editingEvent = $this->editingId ? Event::query()->findOrFail($this->editingId) : null;

        if ($editingEvent) {
            Gate::authorize('update', $editingEvent);
        } else {
            Gate::authorize('create', Event::class);
        }

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'location' => ['required', 'string', 'max:255'],
            'division_id' => ['nullable', 'exists:divisions,id'],
            'check_in_opens_at' => ['required', 'date'],
            'check_in_closes_at' => ['required', 'date', 'after:check_in_opens_at'],
            'late_after' => ['nullable', 'date', 'after_or_equal:check_in_opens_at', 'before_or_equal:check_in_closes_at'],
        ]);

        $payload = [
            'name' => trim($validated['name']),
            'description' => ($validated['description'] ?? '') !== '' ? trim($validated['description']) : null,
            'location' => trim($validated['location']),
            'division_id' => ($validated['division_id'] ?? '') !== '' ? (int) $validated['division_id'] : null,
            'check_in_opens_at' => Carbon::parse($validated['check_in_opens_at']),
            'check_in_closes_at' => Carbon::parse($validated['check_in_closes_at']),
            'late_after' => ($validated['late_after'] ?? '') !== '' ? Carbon::parse($validated['late_after']) : null,
        ];

        if ($editingEvent) {
            $editingEvent->update($payload);
            session()->flash('status', 'Kegiatan diperbarui.');
        } else {
            $activePeriod = Period::query()->active()->first();

            if (! $activePeriod) {
                session()->flash('error', 'Belum ada periode kepengurusan aktif.');
                $this->dispatch('close-modal', 'event-form');

                return;
            }

            $payload['period_id'] = $activePeriod->id;
            $payload['created_by'] = Auth::id();

            Event::query()->create($payload);
            session()->flash('status', 'Kegiatan baru dibuat.');
        }

        $this->dispatch('close-modal', 'event-form');
        unset($this->events);
    }

    public function openCheckInNow(int $eventId): void
    {
        $event = Event::query()->findOrFail($eventId);

        Gate::authorize('update', $event);

        $now = now();
        $closesAt = $event->check_in_closes_at->lte($now)
            ? $now->copy()->addHours(2)
            : $event->check_in_closes_at;

        $event->update([
            'check_in_opens_at' => $now,
            'check_in_closes_at' => $closesAt,
        ]);

        session()->flash('status', "Absen untuk {$event->name} dibuka sekarang.");
        unset($this->events);
    }

    public function closeCheckInNow(int $eventId): void
    {
        $event = Event::query()->findOrFail($eventId);

        Gate::authorize('update', $event);

        $event->update([
            'check_in_closes_at' => now(),
        ]);

        session()->flash('status', "Absen untuk {$event->name} ditutup.");
        unset($this->events);
    }

    public function toggleArchive(int $eventId): void
    {
        $event = Event::query()->findOrFail($eventId);

        Gate::authorize('update', $event);

        $event->update([
            'archived_at' => $event->isArchived() ? null : now(),
        ]);

        session()->flash('status', $event->isArchived() ? 'Kegiatan diarsipkan.' : 'Kegiatan dipulihkan dari arsip.');
        unset($this->events);
    }

    public function confirmDelete(int $eventId): void
    {
        $event = Event::query()->withCount('attendances')->findOrFail($eventId);

        Gate::authorize('delete', $event);

        if ($event->attendances_count > 0) {
            session()->flash('error', 'Kegiatan yang sudah memiliki data kehadiran tidak dapat dihapus. Gunakan fitur Arsipkan.');

            return;
        }

        $this->deletingId = $event->id;
        $this->deletingName = $event->name;
        $this->dispatch('open-modal', 'event-delete');
    }

    public function delete(): void
    {
        if (! $this->deletingId) {
            return;
        }

        $deleted = DB::transaction(function (): bool {
            $event = Event::query()->whereKey($this->deletingId)->lockForUpdate()->firstOrFail();

            Gate::authorize('delete', $event);

            if ($event->attendances()->exists()) {
                return false;
            }

            $event->delete();

            return true;
        });

        if (! $deleted) {
            session()->flash('error', 'Kegiatan yang sudah memiliki data kehadiran tidak dapat dihapus. Gunakan fitur Arsipkan.');
            $this->dispatch('close-modal', 'event-delete');

            return;
        }

        $this->reset('deletingId', 'deletingName');
        $this->dispatch('close-modal', 'event-delete');
        session()->flash('status', 'Kegiatan dihapus.');
        unset($this->events);
    }
}; ?>

<div>
    <header class="mb-6 flex flex-col gap-4 sm:mb-8 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Kegiatan</h1>
            <p class="mt-1 text-sm text-slate-600">
                @if ($this->activePeriod)
                    Periode aktif: <span class="font-medium text-slate-900">{{ $this->activePeriod->name }}</span>.
                @else
                    Belum ada periode aktif.
                @endif
            </p>
        </div>

        @if ($this->activePeriod)
            <x-primary-button type="button" wire:click="openCreate">
                Buat kegiatan
            </x-primary-button>
        @endif
    </header>

    <x-auth-session-status class="mb-6" :status="session('status')" />

    @if (session('error'))
        <div role="alert" class="mb-6 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-600/20">
            {{ session('error') }}
        </div>
    @endif

    @if (! $this->activePeriod)
        <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            Belum ada periode kepengurusan yang aktif. Kegiatan baru membutuhkan satu periode aktif.
            @can('manage-system')
                <a href="{{ route('periods.index') }}" wire:navigate class="ms-1 font-semibold underline underline-offset-4">Atur periode sekarang</a>.
            @else
                Hubungi Super Admin untuk mengaktifkan periode.
            @endcan
        </div>
    @endif

    <div class="rounded-xl border border-slate-200 bg-white">
        <div class="border-b border-slate-200 p-4 sm:p-5">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label for="event-search" class="sr-only">Cari kegiatan</label>
                    <x-text-input wire:model.live.debounce.300ms="search" id="event-search" type="search" class="block w-full" placeholder="Cari nama atau lokasi..." />
                </div>

                <div>
                    <label for="event-period" class="sr-only">Filter periode</label>
                    <select wire:model.live="periodFilter" id="event-period" class="min-h-11 block w-full rounded-lg border-slate-300 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/30">
                        <option value="all">Semua periode</option>
                        @foreach ($this->periods as $period)
                            <option value="{{ $period->id }}">{{ $period->name }}{{ $period->is_active ? ' (Aktif)' : '' }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="event-status" class="sr-only">Filter status</label>
                    <select wire:model.live="statusFilter" id="event-status" class="min-h-11 block w-full rounded-lg border-slate-300 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/30">
                        <option value="">Semua status</option>
                        @foreach (EventStatus::cases() as $statusCase)
                            <option value="{{ $statusCase->value }}">{{ $statusCase->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="event-archive" class="sr-only">Filter arsip</label>
                    <select wire:model.live="archiveFilter" id="event-archive" class="min-h-11 block w-full rounded-lg border-slate-300 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/30">
                        <option value="active">Kegiatan aktif</option>
                        <option value="archived">Diarsipkan</option>
                    </select>
                </div>
            </div>
        </div>

        <div wire:loading.flex wire:target="search,periodFilter,statusFilter,archiveFilter" class="items-center justify-center border-b border-slate-100 bg-slate-50 px-4 py-2 text-xs text-slate-600">
            Memuat daftar kegiatan...
        </div>

        @if ($this->events->isEmpty())
            <div class="px-6 py-12 text-center">
                <p class="text-base font-medium text-slate-900">
                    {{ $archiveFilter === 'archived' ? 'Belum ada kegiatan yang diarsipkan.' : 'Belum ada kegiatan pada filter ini.' }}
                </p>
                <p class="mt-1 text-sm text-slate-600">
                    {{ $archiveFilter === 'archived' ? 'Kegiatan yang diarsipkan akan muncul di sini.' : 'Buat kegiatan baru untuk mulai membuka sesi absensi.' }}
                </p>
                @if ($this->activePeriod && $archiveFilter === 'active')
                    <div class="mt-5">
                        <x-primary-button type="button" wire:click="openCreate">Buat kegiatan</x-primary-button>
                    </div>
                @endif
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($this->events as $event)
                    @php
                        $status = $event->status();
                    @endphp
                    <article wire:key="event-{{ $event->id }}" class="flex flex-col gap-4 p-5 lg:flex-row lg:items-center lg:justify-between">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-base font-semibold text-slate-900">{{ $event->name }}</h2>
                                <span class="inline-flex rounded-md px-2.5 py-0.5 text-xs font-medium {{ $status->badgeClasses() }}">
                                    {{ $status->label() }}
                                </span>
                                @if ($event->isArchived())
                                    <span class="inline-flex rounded-md bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-800 ring-1 ring-amber-600/20">
                                        Arsip
                                    </span>
                                @endif
                            </div>

                            <p class="text-sm text-slate-700">
                                {{ $event->location }} &middot; {{ $event->division?->name ?? 'Seluruh UKM' }} &middot; Periode {{ $event->period->name }}
                            </p>

                            <p class="text-xs text-slate-600">
                                Absen: {{ $event->check_in_opens_at->translatedFormat('j M Y, H:i') }} s.d. {{ $event->check_in_closes_at->translatedFormat('j M Y, H:i') }}
                                @if ($event->late_after)
                                    &middot; Batas terlambat {{ $event->late_after->translatedFormat('H:i') }}
                                @endif
                                &middot; {{ $event->attendances_count }} hadir
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if (! $event->isArchived())
                                <a href="{{ route('events.qr', $event) }}" wire:navigate class="inline-flex min-h-11 items-center rounded-lg bg-brand-600 px-3.5 text-sm font-medium text-white hover:bg-brand-700">
                                    Tampilkan QR
                                </a>
                            @endif

                            <a href="{{ route('events.attendances', $event) }}" wire:navigate class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-3 text-sm font-medium text-slate-700 hover:bg-slate-50">
                                Daftar hadir
                            </a>

                            @if (! $event->isArchived())
                                @if ($status === EventStatus::Upcoming)
                                    <button type="button" wire:click="openCheckInNow({{ $event->id }})" class="inline-flex min-h-11 items-center rounded-lg bg-emerald-600 px-3.5 text-sm font-medium text-white hover:bg-emerald-700">
                                        Buka absen
                                    </button>
                                @elseif ($status === EventStatus::Open)
                                    <button type="button" wire:click="closeCheckInNow({{ $event->id }})" class="inline-flex min-h-11 items-center rounded-lg border border-amber-300 bg-amber-50 px-3.5 text-sm font-medium text-amber-900 hover:bg-amber-100">
                                        Tutup absen
                                    </button>
                                @endif
                            @endif

                            <button type="button" wire:click="openEdit({{ $event->id }})" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-brand-700 hover:bg-brand-50">
                                Ubah
                            </button>

                            <button type="button" wire:click="toggleArchive({{ $event->id }})" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-slate-700 hover:bg-slate-100">
                                {{ $event->isArchived() ? 'Pulihkan' : 'Arsipkan' }}
                            </button>

                            @if ($event->attendances_count === 0)
                                <button type="button" wire:click="confirmDelete({{ $event->id }})" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-red-700 hover:bg-red-50">
                                    Hapus
                                </button>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($this->events->hasPages())
                <div class="border-t border-slate-200 px-5 py-4">
                    {{ $this->events->links() }}
                </div>
            @endif
        @endif
    </div>

    <x-modal name="event-form" maxWidth="lg" focusable>
        <form wire:submit="save" class="p-6">
            <h2 class="text-lg font-semibold text-slate-900">
                {{ $editingId ? 'Ubah kegiatan' : 'Buat kegiatan baru' }}
            </h2>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-input-label for="event-name" value="Nama kegiatan" />
                    <x-text-input wire:model="name" id="event-name" type="text" class="mt-1.5 block w-full" required placeholder="Contoh: Rapat Rutin Bulanan" />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="event-location" value="Lokasi" />
                    <x-text-input wire:model="location" id="event-location" type="text" class="mt-1.5 block w-full" required placeholder="Contoh: Gedung D Ruang 302" />
                    <x-input-error :messages="$errors->get('location')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="event-division" value="Divisi penyelenggara (opsional)" />
                    <select wire:model="division_id" id="event-division" class="min-h-11 mt-1.5 block w-full rounded-lg border-slate-300 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/30">
                        <option value="">Seluruh UKM</option>
                        @foreach ($this->divisions as $division)
                            <option value="{{ $division->id }}">{{ $division->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('division_id')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="event-opens" value="Jam buka absen" />
                    <x-text-input wire:model="check_in_opens_at" id="event-opens" type="datetime-local" class="mt-1.5 block w-full" required />
                    <x-input-error :messages="$errors->get('check_in_opens_at')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="event-closes" value="Jam tutup absen" />
                    <x-text-input wire:model="check_in_closes_at" id="event-closes" type="datetime-local" class="mt-1.5 block w-full" required />
                    <x-input-error :messages="$errors->get('check_in_closes_at')" class="mt-2" />
                </div>

                <div class="sm:col-span-2">
                    <x-input-label for="event-late" value="Batas terlambat (opsional)" />
                    <x-text-input wire:model="late_after" id="event-late" type="datetime-local" class="mt-1.5 block w-full" />
                    <p class="mt-1 text-xs text-slate-600">Anggota yang absen setelah jam ini dicatat terlambat. Kosongkan jika tidak ada batas terlambat.</p>
                    <x-input-error :messages="$errors->get('late_after')" class="mt-2" />
                </div>

                <div class="sm:col-span-2">
                    <x-input-label for="event-description" value="Deskripsi (opsional)" />
                    <textarea wire:model="description" id="event-description" rows="3" class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/30" placeholder="Agenda singkat atau catatan kegiatan"></textarea>
                    <x-input-error :messages="$errors->get('description')" class="mt-2" />
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close-modal', 'event-form')">
                    Batal
                </x-secondary-button>
                <x-primary-button wire:loading.attr="disabled" wire:target="save">
                    <span wire:loading.remove wire:target="save">Simpan</span>
                    <span wire:loading wire:target="save">Menyimpan...</span>
                </x-primary-button>
            </div>
        </form>
    </x-modal>

    <x-modal name="event-delete" maxWidth="md">
        <div class="p-6">
            <h2 class="text-lg font-semibold text-slate-900">Hapus kegiatan?</h2>
            <p class="mt-2 text-sm text-slate-600">
                Kegiatan <span class="font-semibold text-slate-900">{{ $deletingName }}</span> akan dihapus permanen.
            </p>

            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close-modal', 'event-delete')">
                    Batal
                </x-secondary-button>
                <x-danger-button type="button" wire:click="delete" wire:loading.attr="disabled" wire:target="delete">
                    Hapus kegiatan
                </x-danger-button>
            </div>
        </div>
    </x-modal>
</div>
