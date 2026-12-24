<?php

namespace App\Actions;

use App\Enums\AttendanceMethod;
use App\Enums\AttendanceStatus;
use App\Enums\EventStatus;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\User;
use App\Services\AttendanceCodeService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;

class RecordAttendance
{
    public function __construct(private AttendanceCodeService $codes) {}

    /**
     * Record attendance from a scanned QR payload.
     *
     * @return array{ok: bool, message: string, attendance: ?Attendance}
     */
    public function viaQr(User $user, string $payload, ?Carbon $at = null): array
    {
        $now = $at ?? now();

        if (! $user->is_active) {
            return ['ok' => false, 'message' => 'Akun kamu tidak aktif.', 'attendance' => null];
        }

        $parsed = $this->codes->parseQrPayload($payload);

        if ($parsed === null) {
            return ['ok' => false, 'message' => 'QR tidak dikenal. Pastikan kamu memindai QR resmi dari layar BPH.', 'attendance' => null];
        }

        $event = Event::query()
            ->active()
            ->where('public_id', $parsed['public_id'])
            ->first();

        if (! $event) {
            return ['ok' => false, 'message' => 'QR tidak dikenal atau kegiatan sudah diarsipkan.', 'attendance' => null];
        }

        $windowError = $this->checkWindow($event, $now);
        if ($windowError !== null) {
            return ['ok' => false, 'message' => $windowError, 'attendance' => null];
        }

        if (! $this->codes->verifyCode($event, $parsed['code'], $now)) {
            return ['ok' => false, 'message' => 'QR sudah kedaluwarsa. Scan ulang QR terbaru di layar BPH.', 'attendance' => null];
        }

        return $this->store($user, $event, AttendanceMethod::Qr, $now);
    }

    /**
     * Record attendance from a 6-character manual code by matching against currently open events.
     *
     * @return array{ok: bool, message: string, attendance: ?Attendance}
     */
    public function viaCode(User $user, string $code, ?Carbon $at = null): array
    {
        $now = $at ?? now();

        if (! $user->is_active) {
            return ['ok' => false, 'message' => 'Akun kamu tidak aktif.', 'attendance' => null];
        }

        $openEvents = Event::query()
            ->active()
            ->where('check_in_opens_at', '<=', $now)
            ->where('check_in_closes_at', '>=', $now)
            ->get();

        if ($openEvents->isEmpty()) {
            return ['ok' => false, 'message' => 'Saat ini tidak ada kegiatan yang sedang membuka absen.', 'attendance' => null];
        }

        $matchedEvent = $openEvents->first(
            fn (Event $event): bool => $this->codes->verifyCode($event, $code, $now)
        );

        if (! $matchedEvent instanceof Event) {
            return ['ok' => false, 'message' => 'Kode salah atau sudah kedaluwarsa. Periksa kode terbaru di layar BPH.', 'attendance' => null];
        }

        return $this->store($user, $matchedEvent, AttendanceMethod::Code, $now);
    }

    private function checkWindow(Event $event, Carbon $now): ?string
    {
        return match ($event->status($now)) {
            EventStatus::Upcoming => 'Absen belum dibuka. Tunggu hingga jadwal buka absen.',
            EventStatus::Closed => 'Absen sudah ditutup.',
            EventStatus::Open => null,
        };
    }

    /**
     * Persist attendance while safely handling duplicate submissions.
     *
     * @return array{ok: bool, message: string, attendance: ?Attendance}
     */
    private function store(User $user, Event $event, AttendanceMethod $method, Carbon $now): array
    {
        $existing = Attendance::query()
            ->where('event_id', $event->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            return [
                'ok' => false,
                'message' => "Kamu sudah tercatat {$existing->status->label()} untuk {$event->name}.",
                'attendance' => $existing->load('event'),
            ];
        }

        $status = $event->late_after && $now->gt($event->late_after)
            ? AttendanceStatus::Late
            : AttendanceStatus::Present;

        try {
            $attendance = Attendance::query()->create([
                'event_id' => $event->id,
                'user_id' => $user->id,
                'status' => $status,
                'method' => $method,
                'checked_in_at' => $now,
            ]);
        } catch (UniqueConstraintViolationException) {
            return [
                'ok' => false,
                'message' => "Kamu sudah tercatat hadir untuk {$event->name}.",
                'attendance' => null,
            ];
        }

        $attendance->setRelation('event', $event);
        $time = $now->translatedFormat('H:i');

        return [
            'ok' => true,
            'message' => "Kehadiran tercatat pukul {$time} ({$status->label()}).",
            'attendance' => $attendance,
        ];
    }
}
