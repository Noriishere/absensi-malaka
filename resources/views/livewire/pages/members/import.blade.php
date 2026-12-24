<?php

use App\Actions\ParseMemberCsv;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new #[Layout('layouts.app')] #[Title('Import Anggota CSV')] class extends Component
{
    use WithFileUploads;

    public $csvFile = null;

    public string $passwordMode = 'nim';

    public string $customPassword = '';

    /** @var list<array{row: int, nim: string, name: string, entry_year: ?int, division_id: ?int, division_name: ?string, phone: ?string, email: ?string}> */
    public array $validRows = [];

    /** @var list<array{row: int, nim: string, name: string, errors: list<string>}> */
    public array $invalidRows = [];

    public ?string $parseError = null;

    public bool $hasPreview = false;

    public function mount(): void
    {
        Gate::authorize('create', User::class);
    }

    public function preview(ParseMemberCsv $parser): void
    {
        Gate::authorize('create', User::class);

        $this->validate([
            'csvFile' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $result = $parser->handle($this->csvFile->getRealPath());

        $this->validRows = $result['valid'];
        $this->invalidRows = $result['invalid'];
        $this->parseError = $result['error'];
        $this->hasPreview = $result['error'] === null;
    }

    public function import(): void
    {
        Gate::authorize('create', User::class);

        if ($this->validRows === []) {
            $this->parseError = 'Tidak ada baris valid untuk diimpor.';

            return;
        }

        $rules = [
            'passwordMode' => ['required', 'in:nim,custom'],
        ];

        if ($this->passwordMode === 'custom') {
            $rules['customPassword'] = ['required', 'string', 'min:6', 'max:100'];
        }

        $this->validate($rules, [], [
            'customPassword' => 'password sementara',
        ]);

        $importedCount = 0;

        DB::transaction(function () use (&$importedCount): void {
            foreach ($this->validRows as $row) {
                try {
                    User::query()->create([
                        'nim' => $row['nim'],
                        'name' => $row['name'],
                        'entry_year' => $row['entry_year'],
                        'division_id' => $row['division_id'],
                        'phone' => $row['phone'],
                        'email' => $row['email'],
                        'role' => Role::User,
                        'is_active' => true,
                        'must_change_password' => true,
                        'password' => $this->passwordMode === 'custom' ? $this->customPassword : $row['nim'],
                    ]);

                    $importedCount++;
                } catch (UniqueConstraintViolationException) {
                    // Row collided with a concurrent import or member creation; skip safely.
                }
            }
        });

        session()->flash('status', "{$importedCount} anggota berhasil diimpor.");
        $this->redirect(route('members.index'), navigate: true);
    }

    public function resetPreview(): void
    {
        $this->reset('csvFile', 'validRows', 'invalidRows', 'parseError', 'hasPreview');
    }
}; ?>

<div>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-sm text-slate-600">
                    <a href="{{ route('members.index') }}" wire:navigate class="font-medium text-brand-700 hover:underline">Anggota</a>
                    <span aria-hidden="true">/</span>
                    <span class="text-slate-900">Import CSV</span>
                </nav>
                <h1 class="mt-1 text-2xl font-semibold text-slate-900">Import anggota dari CSV</h1>
                <p class="mt-1 text-sm text-slate-600">Unggah file CSV, periksa baris yang valid, lalu konfirmasi impor.</p>
            </div>

            <div class="flex flex-wrap gap-3">
                <a href="{{ route('members.import.template') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Unduh template CSV
                </a>
                <a href="{{ route('members.index') }}" wire:navigate class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Kembali ke daftar
                </a>
            </div>
        </div>
    </x-slot>

    @if ($parseError)
        <div role="alert" class="mb-6 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-600/20">
            {{ $parseError }}
        </div>
    @endif

    <div class="space-y-6">
        <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-8">
            <h2 class="text-base font-semibold text-slate-900">1. Pilih file CSV</h2>
            <p class="mt-1 text-sm text-slate-600">
                Kolom wajib: <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-800">nim</code> dan <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-800">nama</code>.
                Kolom opsional: <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-800">angkatan</code>, <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-800">divisi</code>, <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-800">no_hp</code>, <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-800">email</code>.
            </p>

            <form wire:submit="preview" class="mt-5 flex flex-col gap-4 sm:flex-row sm:items-end">
                <div class="flex-1">
                    <x-input-label for="csv-file" value="File CSV (maks. 2 MB)" />
                    <input wire:model="csvFile" id="csv-file" type="file" accept=".csv,.txt" class="mt-1.5 block w-full text-sm text-slate-700 file:me-4 file:min-h-11 file:rounded-lg file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-brand-700 hover:file:bg-brand-100" required>
                    <x-input-error :messages="$errors->get('csvFile')" class="mt-2" />
                </div>

                <x-primary-button wire:loading.attr="disabled" wire:target="csvFile,preview">
                    <span wire:loading.remove wire:target="csvFile,preview">Pratinjau data</span>
                    <span wire:loading wire:target="csvFile,preview">Membaca file...</span>
                </x-primary-button>
            </form>
        </section>

        @if ($hasPreview)
            <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-8">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">2. Hasil pratinjau</h2>
                        <p class="mt-1 text-sm text-slate-600">
                            {{ count($validRows) }} baris siap diimpor, {{ count($invalidRows) }} baris dilewati karena bermasalah.
                        </p>
                    </div>
                    <x-secondary-button wire:click="resetPreview">Ganti file</x-secondary-button>
                </div>

                @if ($invalidRows !== [])
                    <div class="mt-6">
                        <h3 class="text-sm font-semibold text-red-800">Baris bermasalah (tidak akan diimpor)</h3>
                        <div class="mt-2 overflow-x-auto rounded-lg border border-red-200">
                            <table class="min-w-full divide-y divide-red-200 text-sm">
                                <thead class="bg-red-50 text-left text-xs font-semibold text-red-800">
                                    <tr>
                                        <th scope="col" class="px-4 py-2.5">Baris</th>
                                        <th scope="col" class="px-4 py-2.5">NIM</th>
                                        <th scope="col" class="px-4 py-2.5">Nama</th>
                                        <th scope="col" class="px-4 py-2.5">Alasan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-red-100 bg-white">
                                    @foreach ($invalidRows as $row)
                                        <tr wire:key="invalid-{{ $row['row'] }}">
                                            <td class="px-4 py-2.5 text-slate-700">{{ $row['row'] }}</td>
                                            <td class="px-4 py-2.5 text-slate-900">{{ $row['nim'] !== '' ? $row['nim'] : '-' }}</td>
                                            <td class="px-4 py-2.5 text-slate-900">{{ $row['name'] !== '' ? $row['name'] : '-' }}</td>
                                            <td class="px-4 py-2.5 text-red-700">{{ implode('; ', $row['errors']) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                @if ($validRows !== [])
                    <div class="mt-6">
                        <h3 class="text-sm font-semibold text-slate-900">Baris siap diimpor ({{ count($validRows) }})</h3>
                        <div class="mt-2 overflow-x-auto rounded-lg border border-slate-200">
                            <table class="min-w-full divide-y divide-slate-200 text-sm">
                                <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600">
                                    <tr>
                                        <th scope="col" class="px-4 py-2.5">NIM</th>
                                        <th scope="col" class="px-4 py-2.5">Nama</th>
                                        <th scope="col" class="px-4 py-2.5">Angkatan</th>
                                        <th scope="col" class="px-4 py-2.5">Divisi</th>
                                        <th scope="col" class="px-4 py-2.5">Kontak</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    @foreach ($validRows as $row)
                                        <tr wire:key="valid-{{ $row['row'] }}">
                                            <td class="px-4 py-2.5 font-medium text-slate-900">{{ $row['nim'] }}</td>
                                            <td class="px-4 py-2.5 text-slate-900">{{ $row['name'] }}</td>
                                            <td class="px-4 py-2.5 text-slate-700">{{ $row['entry_year'] ?? '-' }}</td>
                                            <td class="px-4 py-2.5 text-slate-700">{{ $row['division_name'] ?? '-' }}</td>
                                            <td class="px-4 py-2.5 text-slate-600">{{ collect([$row['phone'], $row['email']])->filter()->implode(' / ') ?: '-' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <form wire:submit="import" class="mt-6 border-t border-slate-200 pt-6">
                        <h3 class="text-sm font-semibold text-slate-900">3. Password awal untuk akun baru</h3>
                        <p class="mt-1 text-xs text-slate-600">Semua anggota hasil impor wajib mengganti password saat masuk pertama kali.</p>

                        <div class="mt-3 space-y-3">
                            <label class="flex min-h-11 items-center gap-2.5">
                                <input wire:model.live="passwordMode" type="radio" value="nim" class="size-4 border-slate-300 text-brand-600 focus:ring-brand-600">
                                <span class="text-sm text-slate-800">Samakan dengan NIM masing-masing</span>
                            </label>

                            <label class="flex min-h-11 items-center gap-2.5">
                                <input wire:model.live="passwordMode" type="radio" value="custom" class="size-4 border-slate-300 text-brand-600 focus:ring-brand-600">
                                <span class="text-sm text-slate-800">Gunakan satu password sementara yang sama</span>
                            </label>

                            @if ($passwordMode === 'custom')
                                <div class="max-w-sm ps-6">
                                    <x-input-label for="custom-password" value="Password sementara" />
                                    <x-text-input wire:model="customPassword" id="custom-password" type="text" class="mt-1.5 block w-full" required />
                                    <x-input-error :messages="$errors->get('customPassword')" class="mt-2" />
                                </div>
                            @endif
                        </div>

                        <div class="mt-6">
                            <x-primary-button wire:loading.attr="disabled" wire:target="import">
                                <span wire:loading.remove wire:target="import">Konfirmasi impor {{ count($validRows) }} anggota</span>
                                <span wire:loading wire:target="import">Mengimpor...</span>
                            </x-primary-button>
                        </div>
                    </form>
                @else
                    <p class="mt-6 text-sm text-slate-600">Perbaiki baris bermasalah di atas lalu unggah ulang file CSV.</p>
                @endif
            </section>
        @endif
    </div>
</div>
