<?php

namespace App\Http\Controllers;

use App\Models\Period;
use App\Services\AttendanceRecapService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private AttendanceRecapService $recap) {}

    /**
     * Show the signed-in member's home page.
     */
    public function __invoke(Request $request): View
    {
        $user = $request->user()->loadMissing('division');
        $activePeriod = Period::query()->active()->first();
        $summary = $this->recap->forMember($user, $activePeriod);

        return view('dashboard', [
            'user' => $user,
            'activePeriod' => $activePeriod,
            'summary' => $summary,
        ]);
    }
}
