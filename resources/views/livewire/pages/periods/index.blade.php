<?php

use App\Models\Period;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] #[Title('Periode Kepengurusan')] class extends Component
{
    public ?int $editingId = null;

    public string $name = '';

    public string $starts_on = '';

    public string $ends_on = '';

    public bool $is_active = false;

    public ?int $deletingId = null;

    public string $deletingName = '';

    public function mount(): void
    {
        Gate::authorize('manage-system');
    }

    #[Computed]
    public function periods()
    {
        return Period::query()
            ->withCount('events')
            ->orderByDesc('is_active')
            ->orderByDesc('starts_on')
            ->orderByDesc('id')
            ->get();
    }

    public function openCreate(): void
    {
        Gate::authorize('manage-system');

        $this->resetValidation();
        $this->editingId = null;
        $this->name = '';
        $this->starts_on = '';
        $this->ends_on = '';
        $this->is_active = Period::query()->active()->doesntExist();
        $this->dispatch('open-modal', 'period-form');
    }

    public function openEdit(int $periodId): void
    {
        Gate::authorize('manage-system');

        $period = Period::query()->findOrFail($periodId);

        $this->resetValidation();
        $this->editingId = $period->id;
        $this->name = $period->name;
        $this->starts_on = $period->starts_on->format('Y-m-d');
        $this->ends_on = $period->ends_on->format('Y-m-d');
        $this->is_active = $period->is_active;
        $this->dispatch('open-modal', 'period-form');
    }

    public function save(): void
    {
        Gate::authorize('manage-system');

        $validated = $this->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique(Period::class, 'name')->ignore($this->editingId),
            ],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'is_active' => ['boolean'],
        ]);

        DB::transaction(function () use ($validated): void {
            if ($validated['is_active']) {
                Period::query()->lockForUpdate()->get();
                Period::query()->where('is_active', true)->update(['is_active' => false]);
            }

            if ($this->editingId) {
                Period::query()->whereKey($this->editingId)->lockForUpdate()->firstOrFail()->update($validated);
            } else {
                Period::query()->create($validated);
            }
        });

        session()->flash('status', $this->editingId ? 'Periode diperbarui.' : 'Periode baru ditambahkan.');
        $this->dispatch('close-modal', 'period-form');
        unset($this->periods);
    }

    public function activate(int $periodId): void
    {
        Gate::authorize('manage-system');

        DB::transaction(function () use ($periodId): void {
            Period::query()->lockForUpdate()->get();
            Period::query()->where('is_active', true)->update(['is_active' => false]);
            Period::query()->whereKey($periodId)->lockForUpdate()->firstOrFail()->update(['is_active' => true]);
        });

        session()->flash('status', 'Periode aktif diperbarui.');
        unset($this->periods);
    }

    public function confirmDelete(int $periodId): void
    {
        Gate::authorize('manage-system');

        $period = Period::query()->withCount('events')->findOrFail($periodId);

        if ($period->events_count > 0) {
            session()->flash('error', 'Periode yang sudah memiliki kegiatan tidak dapat dihapus.');

            return;
        }

        $this->deletingId = $period->id;
        $this->deletingName = $period->name;
        $this->dispatch('open-modal', 'period-delete');
    }

    public function delete(): void
    {
        Gate::authorize('manage-system');

        if (! $this->deletingId) {
            return;
        }

        $period = Period::query()->withCount('events')->findOrFail($this->deletingId);

        if ($period->events_count > 0) {
            session()->flash('error', 'Periode yang sudah memiliki kegiatan tidak dapat dihapus.');
            $this->dispatch('close-modal', 'period-delete');

            return;
        }

        $period->delete();

        $this->reset('deletingId', 'deletingName');
        $this->dispatch('close-modal', 'period-delete');
        session()->flash('status', 'Periode dihapus.');
        unset($this->periods);
    }
}; ?>

<div>
    <header class="mb-6 flex flex-col gap-4 sm:mb-8 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Periode kepengurusan</h1>
            <p class="mt-1 text-sm text-slate-600">Hanya satu periode yang aktif pada satu waktu. Kegiatan baru otomatis masuk ke periode aktif.</p>
        </div>

        <x-primary-button type="button" wire:click="openCreate">
            Tambah periode
        </x-primary-button>
    </header>

    <x-auth-session-status class="mb-6" :status="session('status')" />

    @if (session('error'))
        <div role="alert" class="mb-6 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-600/20">
            {{ session('error') }}
        </div>
    @endif

    <div class="rounded-xl border border-slate-200 bg-white">
        @if ($this->periods->isEmpty())
            <div class="px-6 py-12 text-center">
                <p class="text-base font-medium text-slate-900">Belum ada periode kepengurusan.</p>
                <p class="mt-1 text-sm text-slate-600">Buat satu periode aktif agar BPH dapat mulai mencatat kegiatan.</p>
                <div class="mt-5">
                    <x-primary-button type="button" wire:click="openCreate">
                        Tambah periode pertama
                    </x-primary-button>
                </div>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-3.5">Nama periode</th>
                            <th scope="col" class="px-5 py-3.5">Rentang tanggal</th>
                            <th scope="col" class="px-5 py-3.5">Status</th>
                            <th scope="col" class="px-5 py-3.5">Kegiatan</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($this->periods as $period)
                            <tr wire:key="period-{{ $period->id }}" class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5 font-medium text-slate-900">{{ $period->name }}</td>
                                <td class="px-5 py-3.5 text-slate-700">
                                    {{ $period->starts_on->translatedFormat('j M Y') }} s.d. {{ $period->ends_on->translatedFormat('j M Y') }}
                                </td>
                                <td class="px-5 py-3.5">
                                    @if ($period->is_active)
                                        <span class="inline-flex rounded-md bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-800 ring-1 ring-emerald-600/20">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-md bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                                            Tidak aktif
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-slate-700">{{ $period->events_count }}</td>
                                <td class="px-5 py-3.5 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        @if (! $period->is_active)
                                            <button type="button" wire:click="activate({{ $period->id }})" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-emerald-700 hover:bg-emerald-50">
                                                Aktifkan
                                            </button>
                                        @endif
                                        <button type="button" wire:click="openEdit({{ $period->id }})" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-brand-700 hover:bg-brand-50">
                                            Ubah
                                        </button>
                                        @if ($period->events_count === 0)
                                            <button type="button" wire:click="confirmDelete({{ $period->id }})" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-red-700 hover:bg-red-50">
                                                Hapus
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <x-modal name="period-form" maxWidth="md" focusable>
        <form wire:submit="save" class="p-6">
            <h2 class="text-lg font-semibold text-slate-900">
                {{ $editingId ? 'Ubah periode' : 'Tambah periode' }}
            </h2>

            <div class="mt-5 space-y-4">
                <div>
                    <x-input-label for="period-name" value="Nama periode" />
                    <x-text-input wire:model="name" id="period-name" type="text" class="mt-1.5 block w-full" required placeholder="Contoh: 2026/2027" />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <x-input-label for="period-starts" value="Tanggal mulai" />
                        <x-text-input wire:model="starts_on" id="period-starts" type="date" class="mt-1.5 block w-full" required />
                        <x-input-error :messages="$errors->get('starts_on')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="period-ends" value="Tanggal selesai" />
                        <x-text-input wire:model="ends_on" id="period-ends" type="date" class="mt-1.5 block w-full" required />
                        <x-input-error :messages="$errors->get('ends_on')" class="mt-2" />
                    </div>
                </div>

                <label for="period-active" class="flex min-h-11 items-center gap-2.5">
                    <input wire:model="is_active" id="period-active" type="checkbox" class="size-5 rounded border-slate-300 text-brand-600 focus:ring-brand-600">
                    <span class="text-sm text-slate-700">Jadikan periode aktif</span>
                </label>
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close-modal', 'period-form')">
                    Batal
                </x-secondary-button>
                <x-primary-button wire:loading.attr="disabled" wire:target="save">
                    <span wire:loading.remove wire:target="save">Simpan</span>
                    <span wire:loading wire:target="save">Menyimpan...</span>
                </x-primary-button>
            </div>
        </form>
    </x-modal>

    <x-modal name="period-delete" maxWidth="md">
        <div class="p-6">
            <h2 class="text-lg font-semibold text-slate-900">Hapus periode?</h2>
            <p class="mt-2 text-sm text-slate-600">
                Periode <span class="font-semibold text-slate-900">{{ $deletingName }}</span> akan dihapus permanen.
            </p>

            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close-modal', 'period-delete')">
                    Batal
                </x-secondary-button>
                <x-danger-button type="button" wire:click="delete" wire:loading.attr="disabled" wire:target="delete">
                    Hapus periode
                </x-danger-button>
            </div>
        </div>
    </x-modal>
</div>
