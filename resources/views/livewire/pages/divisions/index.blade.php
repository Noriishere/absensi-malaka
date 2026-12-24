<?php

use App\Models\Division;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] #[Title('Divisi')] class extends Component
{
    public ?int $editingId = null;

    public string $name = '';

    public ?int $deletingId = null;

    public string $deletingName = '';

    public int $deletingUsersCount = 0;

    public function mount(): void
    {
        Gate::authorize('manage-organization');
    }

    #[Computed]
    public function divisions()
    {
        return Division::query()
            ->withCount(['users', 'events'])
            ->orderBy('name')
            ->orderBy('id')
            ->get();
    }

    public function openCreate(): void
    {
        Gate::authorize('manage-organization');

        $this->resetValidation();
        $this->editingId = null;
        $this->name = '';
        $this->dispatch('open-modal', 'division-form');
    }

    public function openEdit(int $divisionId): void
    {
        Gate::authorize('manage-organization');

        $division = Division::query()->findOrFail($divisionId);

        $this->resetValidation();
        $this->editingId = $division->id;
        $this->name = $division->name;
        $this->dispatch('open-modal', 'division-form');
    }

    public function save(): void
    {
        Gate::authorize('manage-organization');

        $validated = $this->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique(Division::class, 'name')->ignore($this->editingId),
            ],
        ]);

        if ($this->editingId) {
            Division::query()->findOrFail($this->editingId)->update($validated);
            session()->flash('status', 'Nama divisi diperbarui.');
        } else {
            Division::query()->create($validated);
            session()->flash('status', 'Divisi baru ditambahkan.');
        }

        $this->dispatch('close-modal', 'division-form');
        unset($this->divisions);
    }

    public function confirmDelete(int $divisionId): void
    {
        Gate::authorize('manage-organization');

        $division = Division::query()->withCount('users')->findOrFail($divisionId);

        $this->deletingId = $division->id;
        $this->deletingName = $division->name;
        $this->deletingUsersCount = $division->users_count;
        $this->dispatch('open-modal', 'division-delete');
    }

    public function delete(): void
    {
        Gate::authorize('manage-organization');

        if (! $this->deletingId) {
            return;
        }

        Division::query()->findOrFail($this->deletingId)->delete();

        $this->reset('deletingId', 'deletingName', 'deletingUsersCount');
        $this->dispatch('close-modal', 'division-delete');
        session()->flash('status', 'Divisi dihapus.');
        unset($this->divisions);
    }
}; ?>

<div>
    <header class="mb-6 flex flex-col gap-4 sm:mb-8 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Divisi</h1>
            <p class="mt-1 text-sm text-slate-600">Daftar divisi di UKM MALAKA untuk pengelompokan anggota dan kegiatan.</p>
        </div>

        <x-primary-button type="button" wire:click="openCreate">
            Tambah divisi
        </x-primary-button>
    </header>

    <x-auth-session-status class="mb-6" :status="session('status')" />

    <div class="rounded-xl border border-slate-200 bg-white">
        @if ($this->divisions->isEmpty())
            <div class="px-6 py-12 text-center">
                <p class="text-base font-medium text-slate-900">Belum ada divisi.</p>
                <p class="mt-1 text-sm text-slate-600">Tambahkan divisi terlebih dahulu sebelum mengimpor anggota atau membuat kegiatan per divisi.</p>
                <div class="mt-5">
                    <x-primary-button type="button" wire:click="openCreate">
                        Tambah divisi pertama
                    </x-primary-button>
                </div>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-3.5">Nama divisi</th>
                            <th scope="col" class="px-5 py-3.5">Anggota</th>
                            <th scope="col" class="px-5 py-3.5">Kegiatan</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($this->divisions as $division)
                            <tr wire:key="division-{{ $division->id }}" class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5 font-medium text-slate-900">{{ $division->name }}</td>
                                <td class="px-5 py-3.5 text-slate-700">{{ $division->users_count }}</td>
                                <td class="px-5 py-3.5 text-slate-700">{{ $division->events_count }}</td>
                                <td class="px-5 py-3.5 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button" wire:click="openEdit({{ $division->id }})" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-brand-700 hover:bg-brand-50">
                                            Ubah
                                        </button>
                                        <button type="button" wire:click="confirmDelete({{ $division->id }})" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-red-700 hover:bg-red-50">
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <x-modal name="division-form" maxWidth="md" focusable>
        <form wire:submit="save" class="p-6">
            <h2 class="text-lg font-semibold text-slate-900">
                {{ $editingId ? 'Ubah divisi' : 'Tambah divisi' }}
            </h2>

            <div class="mt-5">
                <x-input-label for="division-name" value="Nama divisi" />
                <x-text-input wire:model="name" id="division-name" type="text" class="mt-1.5 block w-full" required placeholder="Contoh: Humas" />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close-modal', 'division-form')">
                    Batal
                </x-secondary-button>
                <x-primary-button wire:loading.attr="disabled" wire:target="save">
                    <span wire:loading.remove wire:target="save">Simpan</span>
                    <span wire:loading wire:target="save">Menyimpan...</span>
                </x-primary-button>
            </div>
        </form>
    </x-modal>

    <x-modal name="division-delete" maxWidth="md">
        <div class="p-6">
            <h2 class="text-lg font-semibold text-slate-900">Hapus divisi?</h2>
            <p class="mt-2 text-sm text-slate-600">
                Divisi <span class="font-semibold text-slate-900">{{ $deletingName }}</span> akan dihapus permanen.
                @if ($deletingUsersCount > 0)
                    Sebanyak {{ $deletingUsersCount }} anggota di divisi ini tetap aktif, tetapi kolom divisinya akan kosong.
                @endif
            </p>

            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close-modal', 'division-delete')">
                    Batal
                </x-secondary-button>
                <x-danger-button type="button" wire:click="delete" wire:loading.attr="disabled" wire:target="delete">
                    Hapus divisi
                </x-danger-button>
            </div>
        </div>
    </x-modal>
</div>
