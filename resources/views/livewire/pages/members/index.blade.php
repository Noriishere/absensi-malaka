<?php

use App\Enums\Role;
use App\Models\Division;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app')] #[Title('Anggota')] class extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $divisionFilter = '';

    #[Url(except: '')]
    public string $entryYearFilter = '';

    #[Url(except: 'active')]
    public string $statusFilter = 'active';

    #[Url(except: '')]
    public string $roleFilter = '';

    public ?int $editingId = null;

    public string $nim = '';

    public string $name = '';

    public string $entry_year = '';

    public string $division_id = '';

    public string $phone = '';

    public string $email = '';

    public string $role = 'user';

    public string $initial_password = '';

    public ?int $resettingId = null;

    public string $resettingName = '';

    public string $resettingNim = '';

    public string $temporaryPassword = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', User::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedDivisionFilter(): void
    {
        $this->resetPage();
    }

    public function updatedEntryYearFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedRoleFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'divisionFilter', 'entryYearFilter', 'roleFilter');
        $this->statusFilter = 'active';
        $this->resetPage();
    }

    #[Computed]
    public function divisions()
    {
        return Division::query()->orderBy('name')->orderBy('id')->get();
    }

    #[Computed]
    public function entryYears()
    {
        return User::query()
            ->whereNotNull('entry_year')
            ->distinct()
            ->orderByDesc('entry_year')
            ->pluck('entry_year');
    }

    #[Computed]
    public function members()
    {
        return User::query()
            ->with('division')
            ->when($this->search !== '', function ($query): void {
                $term = '%'.trim($this->search).'%';
                $query->where(function ($subQuery) use ($term): void {
                    $subQuery->where('name', 'like', $term)
                        ->orWhere('nim', 'like', $term);
                });
            })
            ->when($this->divisionFilter === 'none', fn ($query) => $query->whereNull('division_id'))
            ->when(ctype_digit($this->divisionFilter), fn ($query) => $query->where('division_id', (int) $this->divisionFilter))
            ->when(ctype_digit($this->entryYearFilter), fn ($query) => $query->where('entry_year', (int) $this->entryYearFilter))
            ->when($this->statusFilter === 'active', fn ($query) => $query->where('is_active', true))
            ->when($this->statusFilter === 'inactive', fn ($query) => $query->where('is_active', false))
            ->when($this->roleFilter !== '' && Role::tryFrom($this->roleFilter) !== null, fn ($query) => $query->where('role', $this->roleFilter))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(15);
    }

    public function openCreate(): void
    {
        Gate::authorize('create', User::class);

        $this->resetValidation();
        $this->editingId = null;
        $this->nim = '';
        $this->name = '';
        $this->entry_year = '';
        $this->division_id = '';
        $this->phone = '';
        $this->email = '';
        $this->role = Role::User->value;
        $this->initial_password = '';
        $this->dispatch('open-modal', 'member-form');
    }

    public function openEdit(int $userId): void
    {
        $member = User::query()->findOrFail($userId);

        Gate::authorize('update', $member);

        $this->resetValidation();
        $this->editingId = $member->id;
        $this->nim = $member->nim;
        $this->name = $member->name;
        $this->entry_year = $member->entry_year ? (string) $member->entry_year : '';
        $this->division_id = $member->division_id ? (string) $member->division_id : '';
        $this->phone = $member->phone ?? '';
        $this->email = $member->email ?? '';
        $this->role = $member->role->value;
        $this->initial_password = '';
        $this->dispatch('open-modal', 'member-form');
    }

    public function save(): void
    {
        $actor = Auth::user();
        $editingUser = $this->editingId ? User::query()->findOrFail($this->editingId) : null;

        if ($editingUser) {
            Gate::authorize('update', $editingUser);
        } else {
            Gate::authorize('create', User::class);
        }

        $rules = [
            'nim' => ['required', 'string', 'max:32', Rule::unique(User::class, 'nim')->ignore($this->editingId)],
            'name' => ['required', 'string', 'max:255'],
            'entry_year' => ['nullable', 'integer', 'between:2000,2100'],
            'division_id' => ['nullable', 'exists:divisions,id'],
            'phone' => ['nullable', 'string', 'max:32', 'regex:/^[0-9+\-\s]+$/'],
            'email' => ['nullable', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class, 'email')->ignore($this->editingId)],
        ];

        if (! $editingUser) {
            $rules['initial_password'] = ['nullable', 'string', 'min:6', 'max:100'];
        }

        $canSetRole = $editingUser
            ? $actor->can('changeRole', $editingUser)
            : $actor->isSuperAdmin();

        if ($canSetRole) {
            $rules['role'] = ['required', Rule::enum(Role::class)];
        }

        $validated = $this->validate($rules);

        $payload = [
            'nim' => trim($validated['nim']),
            'name' => trim($validated['name']),
            'entry_year' => $validated['entry_year'] !== '' && $validated['entry_year'] !== null ? (int) $validated['entry_year'] : null,
            'division_id' => $validated['division_id'] !== '' && $validated['division_id'] !== null ? (int) $validated['division_id'] : null,
            'phone' => ($validated['phone'] ?? '') !== '' ? $validated['phone'] : null,
            'email' => ($validated['email'] ?? '') !== '' ? $validated['email'] : null,
        ];

        if ($canSetRole) {
            $payload['role'] = Role::from($validated['role']);
        }

        if ($editingUser) {
            $editingUser->update($payload);
            session()->flash('status', 'Data anggota diperbarui.');
        } else {
            $payload['role'] = $canSetRole ? Role::from($validated['role']) : Role::User;
            $payload['is_active'] = true;
            $payload['must_change_password'] = true;
            $payload['password'] = ($validated['initial_password'] ?? '') !== ''
                ? $validated['initial_password']
                : $payload['nim'];

            User::query()->create($payload);
            session()->flash('status', 'Anggota baru ditambahkan.');
        }

        $this->dispatch('close-modal', 'member-form');
        unset($this->members, $this->entryYears);
    }

    public function toggleActive(int $userId): void
    {
        $member = User::query()->findOrFail($userId);

        Gate::authorize('toggleActive', $member);

        $member->update(['is_active' => ! $member->is_active]);

        session()->flash('status', $member->is_active ? 'Akun anggota diaktifkan kembali.' : 'Akun anggota dinonaktifkan.');
        unset($this->members);
    }

    public function openResetPassword(int $userId): void
    {
        $member = User::query()->findOrFail($userId);

        Gate::authorize('resetPassword', $member);

        $this->resetValidation();
        $this->resettingId = $member->id;
        $this->resettingName = $member->name;
        $this->resettingNim = $member->nim;
        $this->temporaryPassword = $member->nim;
        $this->dispatch('open-modal', 'member-reset-password');
    }

    public function confirmResetPassword(): void
    {
        if (! $this->resettingId) {
            return;
        }

        $member = User::query()->findOrFail($this->resettingId);

        Gate::authorize('resetPassword', $member);

        $validated = $this->validate([
            'temporaryPassword' => ['required', 'string', 'min:6', 'max:100'],
        ], [], [
            'temporaryPassword' => 'password sementara',
        ]);

        $member->update([
            'password' => $validated['temporaryPassword'],
            'must_change_password' => true,
        ]);

        $this->reset('resettingId', 'resettingName', 'resettingNim', 'temporaryPassword');
        $this->dispatch('close-modal', 'member-reset-password');
        session()->flash('status', "Password sementara untuk {$member->name} sudah diatur. Anggota akan diminta menggantinya saat masuk.");
    }
}; ?>

<div>
    <header class="mb-6 flex flex-col gap-4 sm:mb-8 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Anggota</h1>
            <p class="mt-1 text-sm text-slate-600">Kelola akun anggota UKM MALAKA, status aktif, dan reset password sementara.</p>
        </div>

        <div class="flex flex-wrap gap-3">
            <a href="{{ route('members.import') }}" wire:navigate class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50">
                Import CSV
            </a>
            <x-primary-button type="button" wire:click="openCreate">
                Tambah anggota
            </x-primary-button>
        </div>
    </header>

    <x-auth-session-status class="mb-6" :status="session('status')" />

    <div class="rounded-xl border border-slate-200 bg-white">
        <div class="border-b border-slate-200 p-4 sm:p-5">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
                <div class="sm:col-span-2 lg:col-span-2">
                    <label for="member-search" class="sr-only">Cari nama atau NIM</label>
                    <x-text-input wire:model.live.debounce.300ms="search" id="member-search" type="search" class="block w-full" placeholder="Cari nama atau NIM..." />
                </div>

                <div>
                    <label for="filter-division" class="sr-only">Filter divisi</label>
                    <select wire:model.live="divisionFilter" id="filter-division" class="min-h-11 block w-full rounded-lg border-slate-300 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/30">
                        <option value="">Semua divisi</option>
                        <option value="none">Tanpa divisi</option>
                        @foreach ($this->divisions as $division)
                            <option value="{{ $division->id }}">{{ $division->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-year" class="sr-only">Filter angkatan</label>
                    <select wire:model.live="entryYearFilter" id="filter-year" class="min-h-11 block w-full rounded-lg border-slate-300 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/30">
                        <option value="">Semua angkatan</option>
                        @foreach ($this->entryYears as $year)
                            <option value="{{ $year }}">Angkatan {{ $year }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-status" class="sr-only">Filter status</label>
                    <select wire:model.live="statusFilter" id="filter-status" class="min-h-11 block w-full rounded-lg border-slate-300 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/30">
                        <option value="active">Aktif</option>
                        <option value="inactive">Nonaktif</option>
                        <option value="all">Semua status</option>
                    </select>
                </div>

                @if (auth()->user()->isSuperAdmin())
                    <div>
                        <label for="filter-role" class="sr-only">Filter peran</label>
                        <select wire:model.live="roleFilter" id="filter-role" class="min-h-11 block w-full rounded-lg border-slate-300 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/30">
                            <option value="">Semua peran</option>
                            @foreach (Role::cases() as $roleCase)
                                <option value="{{ $roleCase->value }}">{{ $roleCase->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>
        </div>

        <div wire:loading.flex wire:target="search,divisionFilter,entryYearFilter,statusFilter,roleFilter" class="items-center justify-center border-b border-slate-100 bg-slate-50 px-4 py-2 text-xs text-slate-600">
            Memuat daftar anggota...
        </div>

        @if ($this->members->isEmpty())
            <div class="px-6 py-12 text-center">
                @if ($search !== '' || $divisionFilter !== '' || $entryYearFilter !== '' || $roleFilter !== '' || $statusFilter !== 'active')
                    <p class="text-base font-medium text-slate-900">Tidak ada anggota yang cocok dengan filter.</p>
                    <p class="mt-1 text-sm text-slate-600">Coba ubah kata kunci pencarian atau reset filter untuk melihat seluruh anggota aktif.</p>
                    <div class="mt-5">
                        <x-secondary-button wire:click="resetFilters">Reset filter</x-secondary-button>
                    </div>
                @else
                    <p class="text-base font-medium text-slate-900">Belum ada anggota terdaftar.</p>
                    <p class="mt-1 text-sm text-slate-600">Tambahkan anggota satu per satu atau impor sekaligus lewat file CSV.</p>
                    <div class="mt-5 flex flex-wrap justify-center gap-3">
                        <x-primary-button type="button" wire:click="openCreate">Tambah anggota</x-primary-button>
                        <a href="{{ route('members.import') }}" wire:navigate class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                            Import CSV
                        </a>
                    </div>
                @endif
            </div>
        @else
            {{-- Mobile Card Layout (Responsive Design: Desktop table -> Mobile cards) --}}
            <div class="divide-y divide-slate-100 md:hidden">
                @foreach ($this->members as $member)
                    <article wire:key="member-card-{{ $member->id }}" class="space-y-3 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-semibold text-slate-900">{{ $member->name }}</p>
                                <p class="text-xs text-slate-600">{{ $member->nim }} &middot; {{ $member->role->label() }}</p>
                            </div>
                            @if ($member->is_active)
                                <span class="inline-flex shrink-0 rounded-md bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-800 ring-1 ring-emerald-600/20">Aktif</span>
                            @else
                                <span class="inline-flex shrink-0 rounded-md bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">Nonaktif</span>
                            @endif
                        </div>

                        <p class="text-xs text-slate-600">
                            Divisi: <span class="font-medium text-slate-800">{{ $member->division?->name ?? 'Belum ditentukan' }}</span>
                            &middot; Angkatan: <span class="font-medium text-slate-800">{{ $member->entry_year ?? '-' }}</span>
                        </p>

                        <div class="flex flex-wrap gap-2 pt-1">
                            @can('update', $member)
                                <button type="button" wire:click="openEdit({{ $member->id }})" class="inline-flex min-h-11 items-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-brand-700 hover:bg-brand-50">
                                    Ubah
                                </button>
                            @endcan

                            @can('resetPassword', $member)
                                <button type="button" wire:click="openResetPassword({{ $member->id }})" class="inline-flex min-h-11 items-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                    Reset password
                                </button>
                            @endcan

                            @can('toggleActive', $member)
                                <button type="button" wire:click="toggleActive({{ $member->id }})" class="inline-flex min-h-11 items-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold {{ $member->is_active ? 'text-red-700 hover:bg-red-50' : 'text-emerald-700 hover:bg-emerald-50' }}">
                                    {{ $member->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            @endcan
                        </div>
                    </article>
                @endforeach
            </div>

            {{-- Desktop Table Layout --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-3.5">NIM &amp; Nama</th>
                            <th scope="col" class="px-5 py-3.5">Divisi</th>
                            <th scope="col" class="px-5 py-3.5">Angkatan</th>
                            <th scope="col" class="px-5 py-3.5">Peran</th>
                            <th scope="col" class="px-5 py-3.5">Status</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($this->members as $member)
                            <tr wire:key="member-{{ $member->id }}" class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5">
                                    <p class="font-medium text-slate-900">{{ $member->name }}</p>
                                    <p class="text-xs text-slate-600">{{ $member->nim }}</p>
                                </td>
                                <td class="px-5 py-3.5 text-slate-700">{{ $member->division?->name ?? 'Belum ditentukan' }}</td>
                                <td class="px-5 py-3.5 text-slate-700">{{ $member->entry_year ?? '-' }}</td>
                                <td class="px-5 py-3.5 text-slate-700">{{ $member->role->label() }}</td>
                                <td class="px-5 py-3.5">
                                    @if ($member->is_active)
                                        <span class="inline-flex rounded-md bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-800 ring-1 ring-emerald-600/20">Aktif</span>
                                    @else
                                        <span class="inline-flex rounded-md bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <div class="inline-flex flex-wrap justify-end gap-1">
                                        @can('update', $member)
                                            <button type="button" wire:click="openEdit({{ $member->id }})" class="inline-flex min-h-11 items-center rounded-lg px-2.5 text-sm font-medium text-brand-700 hover:bg-brand-50">
                                                Ubah
                                            </button>
                                        @endcan

                                        @can('resetPassword', $member)
                                            <button type="button" wire:click="openResetPassword({{ $member->id }})" class="inline-flex min-h-11 items-center rounded-lg px-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">
                                                Reset password
                                            </button>
                                        @endcan

                                        @can('toggleActive', $member)
                                            <button type="button" wire:click="toggleActive({{ $member->id }})" class="inline-flex min-h-11 items-center rounded-lg px-2.5 text-sm font-medium {{ $member->is_active ? 'text-red-700 hover:bg-red-50' : 'text-emerald-700 hover:bg-emerald-50' }}">
                                                {{ $member->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($this->members->hasPages())
                <div class="border-t border-slate-200 px-5 py-4">
                    {{ $this->members->links() }}
                </div>
            @endif
        @endif
    </div>

    <x-modal name="member-form" maxWidth="lg" focusable>
        <form wire:submit="save" class="p-6">
            <h2 class="text-lg font-semibold text-slate-900">
                {{ $editingId ? 'Ubah anggota' : 'Tambah anggota' }}
            </h2>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div>
                    <x-input-label for="member-nim" value="NIM" />
                    <x-text-input wire:model="nim" id="member-nim" type="text" class="mt-1.5 block w-full" required />
                    <x-input-error :messages="$errors->get('nim')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="member-name" value="Nama lengkap" />
                    <x-text-input wire:model="name" id="member-name" type="text" class="mt-1.5 block w-full" required />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="member-year" value="Angkatan" />
                    <x-text-input wire:model="entry_year" id="member-year" type="number" min="2000" max="2100" class="mt-1.5 block w-full" placeholder="Contoh: 2024" />
                    <x-input-error :messages="$errors->get('entry_year')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="member-division" value="Divisi" />
                    <select wire:model="division_id" id="member-division" class="min-h-11 mt-1.5 block w-full rounded-lg border-slate-300 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/30">
                        <option value="">Belum ditentukan</option>
                        @foreach ($this->divisions as $division)
                            <option value="{{ $division->id }}">{{ $division->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('division_id')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="member-phone" value="No. HP (opsional)" />
                    <x-text-input wire:model="phone" id="member-phone" type="tel" class="mt-1.5 block w-full" placeholder="08xxxxxxxxxx" />
                    <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="member-email" value="Email (opsional)" />
                    <x-text-input wire:model="email" id="member-email" type="email" class="mt-1.5 block w-full" placeholder="email@example.com" />
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>

                @if (auth()->user()->isSuperAdmin() && $editingId !== auth()->id())
                    <div class="sm:col-span-2">
                        <x-input-label for="member-role" value="Peran" />
                        <select wire:model="role" id="member-role" class="min-h-11 mt-1.5 block w-full rounded-lg border-slate-300 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/30">
                            @foreach (Role::cases() as $roleCase)
                                <option value="{{ $roleCase->value }}">{{ $roleCase->label() }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('role')" class="mt-2" />
                    </div>
                @endif

                @if (! $editingId)
                    <div class="sm:col-span-2">
                        <x-input-label for="member-password" value="Password awal (opsional)" />
                        <x-text-input wire:model="initial_password" id="member-password" type="text" class="mt-1.5 block w-full" placeholder="Kosongkan untuk menyamakan dengan NIM" />
                        <p class="mt-1 text-xs text-slate-600">Anggota akan diminta mengganti password ini saat pertama kali masuk.</p>
                        <x-input-error :messages="$errors->get('initial_password')" class="mt-2" />
                    </div>
                @endif
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close-modal', 'member-form')">
                    Batal
                </x-secondary-button>
                <x-primary-button wire:loading.attr="disabled" wire:target="save">
                    <span wire:loading.remove wire:target="save">Simpan</span>
                    <span wire:loading wire:target="save">Menyimpan...</span>
                </x-primary-button>
            </div>
        </form>
    </x-modal>

    <x-modal name="member-reset-password" maxWidth="md" focusable>
        <form wire:submit="confirmResetPassword" class="p-6">
            <h2 class="text-lg font-semibold text-slate-900">Reset password anggota</h2>
            <p class="mt-1 text-sm text-slate-600">
                Atur password sementara untuk <span class="font-semibold text-slate-900">{{ $resettingName }}</span> ({{ $resettingNim }}). Anggota wajib menggantinya saat masuk.
            </p>

            <div class="mt-5">
                <x-input-label for="temp-password" value="Password sementara" />
                <x-text-input wire:model="temporaryPassword" id="temp-password" type="text" class="mt-1.5 block w-full" required />
                <x-input-error :messages="$errors->get('temporaryPassword')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close-modal', 'member-reset-password')">
                    Batal
                </x-secondary-button>
                <x-primary-button wire:loading.attr="disabled" wire:target="confirmResetPassword">
                    Atur password
                </x-primary-button>
            </div>
        </form>
    </x-modal>
</div>
