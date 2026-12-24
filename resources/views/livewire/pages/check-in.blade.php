<?php

use App\Actions\RecordAttendance;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] #[Title('Absen Kegiatan')] class extends Component
{
    public string $tab = 'scan';

    public string $manualCode = '';

    public ?string $successMessage = null;

    public ?string $successEventName = null;

    public ?string $successStatusLabel = null;

    public ?string $errorMessage = null;

    public function submitQr(string $payload, RecordAttendance $recorder): void
    {
        $this->resetFeedback();

        if (! $this->consumeRateLimit()) {
            return;
        }

        $result = $recorder->viaQr(Auth::user(), $payload);
        $this->applyResult($result);
    }

    public function submitCode(RecordAttendance $recorder): void
    {
        $this->resetFeedback();

        $this->validate([
            'manualCode' => ['required', 'string', 'size:6'],
        ], [
            'manualCode.required' => 'Masukkan kode 6 karakter dari layar BPH.',
            'manualCode.size' => 'Kode harus terdiri dari 6 karakter.',
        ]);

        if (! $this->consumeRateLimit()) {
            return;
        }

        $result = $recorder->viaCode(Auth::user(), $this->manualCode);
        $this->applyResult($result);

        if ($result['ok']) {
            $this->manualCode = '';
        }
    }

    public function resetForNext(): void
    {
        $this->resetFeedback();
        $this->manualCode = '';
    }

    private function resetFeedback(): void
    {
        $this->reset('successMessage', 'successEventName', 'successStatusLabel', 'errorMessage');
    }

    private function consumeRateLimit(): bool
    {
        $key = 'check-in:'.Auth::id();

        if (RateLimiter::tooManyAttempts($key, 15)) {
            $seconds = RateLimiter::availableIn($key);
            $this->errorMessage = "Terlalu banyak percobaan absen. Tunggu {$seconds} detik lalu coba lagi.";

            return false;
        }

        RateLimiter::hit($key, 60);

        return true;
    }

    /**
     * @param  array{ok: bool, message: string, attendance: ?\App\Models\Attendance}  $result
     */
    private function applyResult(array $result): void
    {
        if ($result['ok']) {
            $this->successMessage = $result['message'];
            $this->successEventName = $result['attendance']?->event?->name;
            $this->successStatusLabel = $result['attendance']?->status?->label();

            return;
        }

        $this->errorMessage = $result['message'];
    }
}; ?>

<div class="mx-auto max-w-lg">
    <x-slot name="header">
        <h1 class="text-2xl font-semibold text-slate-900">Absen kegiatan</h1>
        <p class="mt-1 text-sm text-slate-600">Scan QR di layar BPH atau masukkan kode 6 karakter yang sedang tampil.</p>
    </x-slot>

    @if ($successMessage)
        <section
            role="status"
            x-data
            x-init="if (navigator.vibrate) { navigator.vibrate(120); }"
            class="rounded-2xl border border-emerald-200 bg-emerald-50 p-6 text-center sm:p-8"
        >
            <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-emerald-600 text-white" aria-hidden="true">
                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7" />
                </svg>
            </div>
            <p class="mt-3 text-sm font-semibold text-emerald-800">{{ $successStatusLabel ?? 'Tercatat' }}</p>
            @if ($successEventName)
                <h2 class="mt-1 text-xl font-semibold text-slate-900">{{ $successEventName }}</h2>
            @endif
            <p class="mt-2 text-sm text-slate-700">{{ $successMessage }}</p>

            <div class="mt-6 flex flex-wrap justify-center gap-3">
                <a href="{{ route('dashboard') }}" wire:navigate class="inline-flex min-h-11 items-center justify-center rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">
                    Kembali ke beranda
                </a>
                <x-secondary-button wire:click="resetForNext">Absen kegiatan lain</x-secondary-button>
            </div>
        </section>
    @else
        <div
            class="rounded-2xl border border-slate-200 bg-white"
            x-data="{
                tab: @entangle('tab'),
                scanner: null,
                init() {
                    if (typeof window.malakaQrScanner === 'function') {
                        this.scanner = window.malakaQrScanner('qr-reader', (text) => {
                            $wire.submitQr(text);
                        });
                    }
                    this.$watch('tab', (value) => {
                        if (value !== 'scan' && this.scanner) {
                            this.scanner.stop();
                        }
                    });
                },
                destroy() {
                    if (this.scanner) {
                        this.scanner.stop();
                    }
                }
            }"
        >
            <div class="grid grid-cols-2 border-b border-slate-200" role="tablist" aria-label="Metode absen">
                <button
                    type="button"
                    role="tab"
                    :aria-selected="tab === 'scan'"
                    @click="tab = 'scan'"
                    class="min-h-12 border-b-2 px-4 text-sm font-semibold transition-colors"
                    :class="tab === 'scan' ? 'border-brand-600 text-brand-700' : 'border-transparent text-slate-600 hover:text-slate-900'"
                >
                    Scan QR
                </button>
                <button
                    type="button"
                    role="tab"
                    :aria-selected="tab === 'code'"
                    @click="tab = 'code'"
                    class="min-h-12 border-b-2 px-4 text-sm font-semibold transition-colors"
                    :class="tab === 'code' ? 'border-brand-600 text-brand-700' : 'border-transparent text-slate-600 hover:text-slate-900'"
                >
                    Kode manual
                </button>
            </div>

            <div class="p-5 sm:p-6">
                @if ($errorMessage)
                    <div role="alert" class="mb-5 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-600/20">
                        {{ $errorMessage }}
                    </div>
                @endif

                <div x-show="tab === 'scan'" x-cloak class="space-y-4">
                    <div id="qr-reader" wire:ignore class="overflow-hidden rounded-xl bg-slate-900"></div>

                    <template x-if="scanner && scanner.cameraError">
                        <div role="alert" class="rounded-lg bg-amber-50 p-4 text-sm text-amber-900 ring-1 ring-amber-600/20">
                            <p x-text="scanner.cameraError"></p>
                            <button type="button" @click="tab = 'code'" class="mt-2 font-semibold text-brand-700 underline underline-offset-4">
                                Pindah ke input kode manual
                            </button>
                        </div>
                    </template>

                    <div class="flex flex-wrap gap-3">
                        <button
                            type="button"
                            x-show="!scanner || scanner.cameraState !== 'running'"
                            @click="scanner && scanner.start()"
                            class="inline-flex min-h-11 flex-1 items-center justify-center rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700"
                        >
                            Aktifkan kamera
                        </button>
                        <button
                            type="button"
                            x-show="scanner && scanner.cameraState === 'running'"
                            @click="scanner && scanner.stop()"
                            class="inline-flex min-h-11 flex-1 items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                        >
                            Hentikan kamera
                        </button>
                    </div>

                    <p class="text-xs text-slate-600">
                        Arahkan kamera ke QR di layar BPH. Jika kamera bermasalah, gunakan tab Kode manual.
                    </p>
                </div>

                <div x-show="tab === 'code'" x-cloak>
                    <form wire:submit="submitCode" class="space-y-5">
                        <div>
                            <x-input-label for="manual-code" value="Kode 6 karakter" />
                            <x-text-input
                                wire:model="manualCode"
                                id="manual-code"
                                type="text"
                                maxlength="6"
                                autocomplete="off"
                                autocapitalize="characters"
                                class="mt-1.5 block w-full text-center font-mono text-2xl font-semibold uppercase tracking-[0.25em]"
                                placeholder="XXXXXX"
                                required
                            />
                            <x-input-error :messages="$errors->get('manualCode')" class="mt-2" />
                            <p class="mt-1.5 text-xs text-slate-600">Ketik kode yang tampil di bawah QR pada layar BPH.</p>
                        </div>

                        <x-primary-button class="w-full" wire:loading.attr="disabled" wire:target="submitCode">
                            <span wire:loading.remove wire:target="submitCode">Kirim absen</span>
                            <span wire:loading wire:target="submitCode">Memeriksa kode...</span>
                        </x-primary-button>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
