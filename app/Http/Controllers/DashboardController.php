<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\Period;
use App\Services\AttendanceRecapService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private AttendanceRecapService $recap) {}

    /**
     * Show the signed-in member's home page prioritized by current attendance tasks.
     */
    public function __invoke(Request $request): View
    {
        $now = now();
        $user = $request->user()->loadMissing('division');
        $activePeriod = Period::query()->active()->first();
        $summary = $this->recap->forMember($user, $activePeriod);

        $openEvents = Event::query()
            ->active()
            ->with('division')
            ->where('check_in_opens_at', '<=', $now)
            ->where('check_in_closes_at', '>=', $now)
            ->orderBy('check_in_closes_at')
            ->orderBy('id')
            ->get();

        $myOpenAttendances = $openEvents->isNotEmpty()
            ? Attendance::query()
                ->where('user_id', $user->id)
                ->whereIn('event_id', $openEvents->pluck('id'))
                ->get()
                ->keyBy('event_id')
            : collect();

        $upcomingEvent = Event::query()
            ->active()
            ->with('division')
            ->where('check_in_opens_at', '>', $now)
            ->orderBy('check_in_opens_at')
            ->orderBy('id')
            ->first();

        return view('dashboard', [
            'user' => $user,
            'activePeriod' => $activePeriod,
            'summary' => $summary,
            'openEvents' => $openEvents,
            'myOpenAttendances' => $myOpenAttendances,
            'upcomingEvent' => $upcomingEvent,
        ]);
    }
}
