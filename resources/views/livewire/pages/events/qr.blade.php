<?php

use App\Enums\EventStatus;
use App\Models\Event;
use App\Services\AttendanceCodeService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] #[Title('Tampilkan QR Absensi')] class extends Component
{
    public Event $event;

    public int $currentSlot = 0;

    public int $slotSeconds = 30;

    public int $slotExpiresAtMs = 0;

    public int $serverNowMs = 0;

    public function mount(Event $event): void
    {
        Gate::authorize('update', $event);

        $this->event = $event->load(['period', 'division']);
        $this->syncSlotClock();
    }

    private function syncSlotClock(): void
    {
        $now = now();
        $codes = app(AttendanceCodeService::class);
        $slotSeconds = $codes->slotSeconds();
        $slot = $codes->currentSlot($now);

        $this->slotSeconds = $slotSeconds;
        $this->currentSlot = $slot;
        $this->serverNowMs = $now->getTimestampMs();
        $this->slotExpiresAtMs = (($slot + 1) * $slotSeconds) * 1000;
    }

    #[Computed]
    public function status(): EventStatus
    {
        return $this->event->status();
    }

    #[Computed]
    public function attendancesCount(): int
    {
        return $this->event->attendances()->count();
    }

    #[Computed]
    public function currentCode(): string
    {
        return app(AttendanceCodeService::class)->codeForSlot($this->event, $this->currentSlot);
    }

    #[Computed]
    public function qrSvg(): string
    {
        return app(AttendanceCodeService::class)->qrSvgForSlot($this->event, $this->currentSlot);
    }

    #[Computed]
    public function secondsRemaining(): int
    {
        $leftMs = $this->slotExpiresAtMs - $this->serverNowMs;

        return max(0, min($this->slotSeconds, (int) ceil($leftMs / 1000)));
    }

    public function refreshCode(): void
    {
        Gate::authorize('update', $this->event);

        $this->event->refresh();
        $this->syncSlotClock();
        unset($this->status, $this->attendancesCount, $this->currentCode, $this->qrSvg, $this->secondsRemaining);
    }

    public function regenerateSecret(): void
    {
        Gate::authorize('update', $this->event);

        $this->event->rotateSecret();
        $this->syncSlotClock();
        $this->dispatch('close-modal', 'confirm-rotate-secret');
        session()->flash('status', 'Rahasia QR dibuat ulang. QR dan kode lama langsung tidak berlaku.');
        unset($this->currentCode, $this->qrSvg, $this->secondsRemaining);
    }

    public function openCheckInNow(): void
    {
        Gate::authorize('update', $this->event);

        $now = now();
        $closesAt = $this->event->check_in_closes_at->lte($now)
            ? $now->copy()->addHours(2)
            : $this->event->check_in_closes_at;

        $this->event->update([
            'check_in_opens_at' => $now,
            'check_in_closes_at' => $closesAt,
        ]);

        $this->syncSlotClock();
        unset($this->status, $this->currentCode, $this->qrSvg, $this->secondsRemaining);
    }

    public function closeCheckInNow(): void
    {
        Gate::authorize('update', $this->event);

        $this->event->update(['check_in_closes_at' => now()]);
        unset($this->status);
    }
}; ?>

<div
    wire:poll.5s="refreshCode"
    x-data="{
        remaining: {{ $this->secondsRemaining }},
        slotSeconds: {{ $slotSeconds }},
        offsetMs: 0,
        expiresAtMs: {{ $slotExpiresAtMs }},
        refreshing: false,
        pendingTimeout: null,
        timer: null,
        syncFromWire() {
            const serverNow = Number($wire.serverNowMs);
            const nextExpires = Number($wire.slotExpiresAtMs);
            const nextDuration = Number($wire.slotSeconds);
            if (nextDuration > 0) {
                this.slotSeconds = nextDuration;
            }
            if (serverNow > 0) {
                this.offsetMs = serverNow - Date.now();
            }
            if (nextExpires > 0 && nextExpires >= this.expiresAtMs) {
                if (nextExpires > this.expiresAtMs) {
                    this.refreshing = false;
                }
                this.expiresAtMs = nextExpires;
            }
            this.tick();
        },
        tick() {
            const nowMs = Date.now() + this.offsetMs;
            const leftMs = this.expiresAtMs - nowMs;

            if (leftMs <= 0) {
                this.remaining = 0;
                if (!this.refreshing) {
                    this.refreshing = true;
                    this.pendingTimeout = setTimeout(async () => {
                        try {
                            await $wire.refreshCode();
                        } finally {
                            setTimeout(() => { this.refreshing = false; }, 1000);
                        }
                    }, 150);
                }
                return;
            }

            this.remaining = Math.min(this.slotSeconds, Math.ceil(leftMs / 1000));
        },
        init() {
            this.syncFromWire();
            this.$watch('$wire.slotExpiresAtMs', () => this.syncFromWire());
            this.$watch('$wire.serverNowMs', () => this.syncFromWire());
            this.timer = setInterval(() => this.tick(), 250);
        },
        destroy() {
            if (this.timer) {
                clearInterval(this.timer);
            }
            if (this.pendingTimeout) {
                clearTimeout(this.pendingTimeout);
            }
        }
    }"
>
    <header class="mb-6 flex flex-col gap-3 sm:mb-8 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-sm text-slate-600">
                <a href="{{ route('events.index') }}" wire:navigate class="font-medium text-brand-700 hover:underline">Kegiatan</a>
                <span aria-hidden="true">/</span>
                <span class="text-slate-900">Tampilkan QR</span>
            </nav>
            <h1 class="mt-1 text-2xl font-semibold text-slate-900">{{ $event->name }}</h1>
            <p class="mt-0.5 text-sm text-slate-600">
                {{ $event->location }} &middot; {{ $event->division?->name ?? 'Seluruh UKM' }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($this->status === EventStatus::Upcoming)
                <button type="button" wire:click="openCheckInNow" class="inline-flex min-h-11 items-center rounded-lg bg-emerald-600 px-4 text-sm font-semibold text-white hover:bg-emerald-700">
                    Buka absen sekarang
                </button>
            @elseif ($this->status === EventStatus::Open)
                <button type="button" wire:click="closeCheckInNow" class="inline-flex min-h-11 items-center rounded-lg border border-amber-300 bg-amber-50 px-4 text-sm font-semibold text-amber-900 hover:bg-amber-100">
                    Tutup absen
                </button>
            @endif

            <x-secondary-button x-on:click="$dispatch('open-modal', 'confirm-rotate-secret')">
                Buat ulang rahasia
            </x-secondary-button>
        </div>
    </header>

    <x-auth-session-status class="mb-6" :status="session('status')" />

    <div class="rounded-2xl bg-brand-950 p-6 text-white sm:p-10">
        @if ($event->isArchived())
            <div class="py-12 text-center">
                <p class="text-xl font-semibold">Kegiatan ini sudah diarsipkan.</p>
                <p class="mt-2 text-sm text-slate-300">Pulihkan kegiatan dari daftar kegiatan jika ingin membuka absensi lagi.</p>
            </div>
        @elseif ($this->status === EventStatus::Upcoming)
            <div class="py-12 text-center">
                <p class="text-xl font-semibold">Absen belum dibuka</p>
                <p class="mt-2 text-sm text-slate-300">
                    Jadwal buka: {{ $event->check_in_opens_at->translatedFormat('l, j F Y H:i') }} WIB.
                </p>
                <div class="mt-6">
                    <button type="button" wire:click="openCheckInNow" class="inline-flex min-h-11 items-center rounded-lg bg-emerald-600 px-5 text-sm font-semibold text-white hover:bg-emerald-500">
                        Buka absen sekarang
                    </button>
                </div>
            </div>
        @elseif ($this->status === EventStatus::Closed)
            <div class="py-12 text-center">
                <p class="text-xl font-semibold">Sesi absen sudah ditutup</p>
                <p class="mt-2 text-sm text-slate-300">
                    Total tercatat: <span class="font-semibold text-white">{{ $this->attendancesCount }} anggota</span>.
                </p>
            </div>
        @else
            <div class="grid items-center gap-8 lg:grid-cols-[minmax(0,360px)_1fr]">
                <div class="mx-auto w-full max-w-sm rounded-2xl bg-white p-5">
                    <div class="aspect-square w-full [&>svg]:h-full [&>svg]:w-full" aria-label="QR Code absensi kegiatan">
                        {!! $this->qrSvg !!}
                    </div>
                </div>

                <div class="space-y-6 text-center lg:text-left">
                    <div>
                        <p class="text-sm font-medium text-slate-300">Scan QR lewat menu Absen, atau masukkan kode berikut:</p>
                        <p class="mt-2 font-mono text-5xl font-bold tracking-[0.2em] text-white sm:text-6xl" aria-live="polite">
                            {{ $this->currentCode }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center justify-center gap-6 border-t border-white/10 pt-6 lg:justify-start">
                        <div>
                            <p class="text-xs text-slate-300">Berganti dalam</p>
                            <p class="mt-1 text-2xl font-semibold tabular-nums text-white">
                                <span x-text="remaining">{{ $this->secondsRemaining }}</span> detik
                            </p>
                        </div>

                        <div class="h-10 w-px bg-white/15" aria-hidden="true"></div>

                        <div>
                            <p class="text-xs text-slate-300">Sudah absen</p>
                            <p class="mt-1 text-2xl font-semibold tabular-nums text-white">
                                {{ $this->attendancesCount }} orang
                            </p>
                        </div>

                        @if ($event->late_after)
                            <div class="h-10 w-px bg-white/15" aria-hidden="true"></div>

                            <div>
                                <p class="text-xs text-slate-300">Batas terlambat</p>
                                <p class="mt-1 text-2xl font-semibold tabular-nums text-white">
                                    {{ $event->late_after->translatedFormat('H:i') }}
                                </p>
                            </div>
                        @endif
                    </div>

                    <p class="text-xs text-slate-300">
                        Tutup absen: {{ $event->check_in_closes_at->translatedFormat('H:i') }} WIB. QR dan kode berganti otomatis tiap {{ $slotSeconds }} detik.
                    </p>
                </div>
            </div>
        @endif
    </div>

    <x-modal name="confirm-rotate-secret" maxWidth="md">
        <div class="p-6">
            <h2 class="text-lg font-semibold text-slate-900">Buat ulang rahasia QR?</h2>
            <p class="mt-2 text-sm text-slate-600">
                QR dan kode yang tampil sebelumnya langsung tidak berlaku, termasuk masa tenggang {{ $slotSeconds }} detik. Gunakan ini jika ada dugaan kebocoran.
            </p>

            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close-modal', 'confirm-rotate-secret')">
                    Batal
                </x-secondary-button>
                <x-danger-button type="button" wire:click="regenerateSecret">
                    Buat ulang rahasia
                </x-danger-button>
            </div>
        </div>
    </x-modal>
</div>
