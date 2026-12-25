<?php

use App\Models\Period;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] #[Title('Pengaturan')] class extends Component
{
    public string $organizationName = '';

    public string $organizationSubtitle = '';

    public string $activePeriodId = '';

    public int $qrRotationSeconds = Setting::DEFAULT_QR_ROTATION_SECONDS;

    public function mount(): void
    {
        Gate::authorize('manage-system');

        $this->organizationName = Setting::organizationName();
        $this->organizationSubtitle = Setting::organizationSubtitle();
        $this->activePeriodId = (string) (Period::query()->active()->value('id') ?? '');
        $this->qrRotationSeconds = Setting::qrRotationSeconds();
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

    public function save(): void
    {
        Gate::authorize('manage-system');

        $validated = $this->validate([
            'organizationName' => ['required', 'string', 'max:150'],
            'organizationSubtitle' => ['required', 'string', 'max:150'],
            'activePeriodId' => ['nullable', 'exists:periods,id'],
            'qrRotationSeconds' => [
                'required',
                'integer',
                'between:'.Setting::MIN_QR_ROTATION_SECONDS.','.Setting::MAX_QR_ROTATION_SECONDS,
            ],
        ], [], [
            'organizationName' => 'nama organisasi',
            'organizationSubtitle' => 'sub-judul organisasi',
            'activePeriodId' => 'periode aktif',
            'qrRotationSeconds' => 'durasi rotasi QR',
        ]);

        Setting::setValue('organization_name', trim($validated['organizationName']));
        Setting::setValue('organization_subtitle', trim($validated['organizationSubtitle']));
        Setting::setValue('qr_rotation_seconds', (string) $validated['qrRotationSeconds']);

        if (($validated['activePeriodId'] ?? '') !== '') {
            DB::transaction(function () use ($validated): void {
                Period::query()->lockForUpdate()->get();
                Period::query()->where('is_active', true)->update(['is_active' => false]);
                Period::query()->whereKey((int) $validated['activePeriodId'])->lockForUpdate()->firstOrFail()->update(['is_active' => true]);
            });
        }

        session()->flash('status', 'Pengaturan aplikasi disimpan.');
        unset($this->periods);
    }
}; ?>

<div class="max-w-2xl">
    <x-slot name="header">
        <h1 class="text-2xl font-semibold text-slate-900">Pengaturan aplikasi</h1>
        <p class="mt-1 text-sm text-slate-600">Identitas organisasi pada kop laporan PDF, halaman masuk, dan periode aktif.</p>
    </x-slot>

    <x-auth-session-status class="mb-6" :status="session('status')" />

    <div class="rounded-xl border border-slate-200 bg-white p-5 sm:p-8">
        <form wire:submit="save" class="space-y-5">
            <div>
                <x-input-label for="org-name" value="Nama organisasi" />
                <x-text-input wire:model="organizationName" id="org-name" type="text" class="mt-1.5 block w-full" required />
                <x-input-error :messages="$errors->get('organizationName')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="org-subtitle" value="Sub-judul / institusi" />
                <x-text-input wire:model="organizationSubtitle" id="org-subtitle" type="text" class="mt-1.5 block w-full" required />
                <x-input-error :messages="$errors->get('organizationSubtitle')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="active-period" value="Periode kepengurusan aktif" />
                @if ($this->periods->isEmpty())
                    <p class="mt-1.5 text-sm text-slate-600">
                        Belum ada periode. <a href="{{ route('periods.index') }}" wire:navigate class="font-semibold text-brand-700 underline underline-offset-4">Buat periode di sini</a>.
                    </p>
                @else
                    <select wire:model="activePeriodId" id="active-period" class="min-h-11 mt-1.5 block w-full rounded-lg border-slate-300 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/30">
                        <option value="">Tidak diubah</option>
                        @foreach ($this->periods as $period)
                            <option value="{{ $period->id }}">{{ $period->name }}{{ $period->is_active ? ' (Aktif saat ini)' : '' }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('activePeriodId')" class="mt-2" />
                @endif
            </div>

            <div>
                <x-input-label for="qr-rotation-seconds" value="Durasi rotasi QR &amp; kode (detik)" />
                <x-text-input
                    wire:model="qrRotationSeconds"
                    id="qr-rotation-seconds"
                    type="number"
                    min="{{ Setting::MIN_QR_ROTATION_SECONDS }}"
                    max="{{ Setting::MAX_QR_ROTATION_SECONDS }}"
                    class="mt-1.5 block w-full sm:max-w-xs"
                    required
                />
                <p class="mt-1.5 text-xs text-slate-600">
                    Rentang {{ Setting::MIN_QR_ROTATION_SECONDS }} sampai {{ Setting::MAX_QR_ROTATION_SECONDS }} detik (default {{ Setting::DEFAULT_QR_ROTATION_SECONDS }} detik). Masa tenggang slot sebelumnya mengikuti durasi ini.
                </p>
                <x-input-error :messages="$errors->get('qrRotationSeconds')" class="mt-2" />
            </div>

            <div class="pt-2">
                <x-primary-button wire:loading.attr="disabled" wire:target="save">
                    <span wire:loading.remove wire:target="save">Simpan pengaturan</span>
                    <span wire:loading wire:target="save">Menyimpan...</span>
                </x-primary-button>
            </div>
        </form>
    </div>
</div>
