<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\Period;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class AttendanceRecapService
{
    /**
     * Build the full attendance roster for a single event (all active members).
     *
     * @return array{
     *     event: Event,
     *     rows: Collection<int, array{user: User, attendance: ?Attendance}>,
     *     summary: array{hadir: int, terlambat: int, izin: int, sakit: int, alpa: int, belum: int}
     * }
     */
    public function forEvent(Event $event, ?int $divisionId = null): array
    {
        $event->loadMissing(['period', 'division']);

        $attendances = Attendance::query()
            ->with('editor:id,name')
            ->where('event_id', $event->id)
            ->get()
            ->keyBy('user_id');

        $members = User::query()
            ->with('division')
            ->where('is_active', true)
            ->when($divisionId !== null, fn ($query) => $query->where('division_id', $divisionId))
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        $summary = [
            'hadir' => 0,
            'terlambat' => 0,
            'izin' => 0,
            'sakit' => 0,
            'alpa' => 0,
            'belum' => 0,
        ];

        $rows = $members->map(function (User $member) use ($attendances, &$summary): array {
            /** @var ?Attendance $attendance */
            $attendance = $attendances->get($member->id);

            if ($attendance) {
                $summary[$attendance->status->value]++;
            } else {
                $summary['belum']++;
            }

            return [
                'user' => $member,
                'attendance' => $attendance,
            ];
        });

        return [
            'event' => $event,
            'rows' => $rows,
            'summary' => $summary,
        ];
    }

    /**
     * Build a period/date-range matrix (members x events) with totals and attendance percentages.
     *
     * @return array{
     *     events: Collection<int, Event>,
     *     rows: Collection<int, array{
     *         user: User,
     *         statuses: array<int, ?AttendanceStatus>,
     *         present_total: int,
     *         hadir: int,
     *         terlambat: int,
     *         izin: int,
     *         sakit: int,
     *         alpa: int,
     *         percentage: float
     *     }>
     * }
     */
    public function forPeriod(?Period $period, ?Carbon $from = null, ?Carbon $to = null, ?int $divisionId = null): array
    {
        $events = Event::query()
            ->active()
            ->when($period !== null, fn ($query) => $query->where('period_id', $period->id))
            ->when($from !== null, fn ($query) => $query->where('check_in_opens_at', '>=', $from->copy()->startOfDay()))
            ->when($to !== null, fn ($query) => $query->where('check_in_opens_at', '<=', $to->copy()->endOfDay()))
            ->orderBy('check_in_opens_at')
            ->orderBy('id')
            ->get();

        $members = User::query()
            ->with('division')
            ->where('is_active', true)
            ->when($divisionId !== null, fn ($query) => $query->where('division_id', $divisionId))
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        $eventIds = $events->pluck('id');

        $attendanceMap = Attendance::query()
            ->whereIn('event_id', $eventIds)
            ->whereIn('user_id', $members->pluck('id'))
            ->get()
            ->groupBy('user_id')
            ->map(fn (Collection $items): Collection => $items->keyBy('event_id'));

        $totalEvents = $events->count();

        $rows = $members->map(function (User $member) use ($events, $attendanceMap, $totalEvents): array {
            /** @var Collection<int, Attendance> $memberAttendances */
            $memberAttendances = $attendanceMap->get($member->id, collect());

            $statuses = [];
            $counts = [
                'hadir' => 0,
                'terlambat' => 0,
                'izin' => 0,
                'sakit' => 0,
                'alpa' => 0,
            ];

            foreach ($events as $event) {
                /** @var ?Attendance $attendance */
                $attendance = $memberAttendances->get($event->id);
                $status = $attendance?->status;
                $statuses[$event->id] = $status;

                if ($status !== null) {
                    $counts[$status->value]++;
                }
            }

            $presentTotal = $counts['hadir'] + $counts['terlambat'];
            $percentage = $totalEvents > 0 ? round(($presentTotal / $totalEvents) * 100, 1) : 0.0;

            return [
                'user' => $member,
                'statuses' => $statuses,
                'present_total' => $presentTotal,
                'hadir' => $counts['hadir'],
                'terlambat' => $counts['terlambat'],
                'izin' => $counts['izin'],
                'sakit' => $counts['sakit'],
                'alpa' => $counts['alpa'],
                'percentage' => $percentage,
            ];
        });

        return [
            'events' => $events,
            'rows' => $rows,
        ];
    }

    /**
     * Build a single member's attendance history and attendance percentage for a period.
     *
     * @return array{
     *     events: Collection<int, array{event: Event, attendance: ?Attendance}>,
     *     total_events: int,
     *     attended_count: int,
     *     percentage: float
     * }
     */
    public function forMember(User $user, ?Period $period): array
    {
        if (! $period) {
            return [
                'events' => collect(),
                'total_events' => 0,
                'attended_count' => 0,
                'percentage' => 0.0,
            ];
        }

        $events = Event::query()
            ->active()
            ->with('division')
            ->where('period_id', $period->id)
            ->orderByDesc('check_in_opens_at')
            ->orderByDesc('id')
            ->get();

        $attendances = Attendance::query()
            ->where('user_id', $user->id)
            ->whereIn('event_id', $events->pluck('id'))
            ->get()
            ->keyBy('event_id');

        $attendedCount = 0;

        $rows = $events->map(function (Event $event) use ($attendances, &$attendedCount): array {
            /** @var ?Attendance $attendance */
            $attendance = $attendances->get($event->id);

            if ($attendance && in_array($attendance->status, [AttendanceStatus::Present, AttendanceStatus::Late], true)) {
                $attendedCount++;
            }

            return [
                'event' => $event,
                'attendance' => $attendance,
            ];
        });

        $totalEvents = $events->count();
        $percentage = $totalEvents > 0 ? round(($attendedCount / $totalEvents) * 100, 1) : 0.0;

        return [
            'events' => $rows,
            'total_events' => $totalEvents,
            'attended_count' => $attendedCount,
            'percentage' => $percentage,
        ];
    }
}
