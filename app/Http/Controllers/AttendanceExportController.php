<?php

namespace App\Http\Controllers;

use App\Models\Division;
use App\Models\Event;
use App\Models\Period;
use App\Models\Setting;
use App\Services\AttendanceRecapService;
use App\Services\XlsxBuilder;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class AttendanceExportController extends Controller
{
    public function __construct(
        private AttendanceRecapService $recap,
        private XlsxBuilder $xlsx,
    ) {}

    public function eventExcel(Event $event): Response
    {
        $data = $this->recap->forEvent($event);

        $rows = [
            ['NIM', 'Nama', 'Divisi', 'Angkatan', 'Status', 'Jam Absen', 'Metode', 'Catatan'],
        ];

        foreach ($data['rows'] as $row) {
            $member = $row['user'];
            $attendance = $row['attendance'];

            $rows[] = [
                $member->nim,
                $member->name,
                $member->division?->name ?? '-',
                $member->entry_year ?? '',
                $attendance?->status?->label() ?? 'Belum absen',
                $attendance?->checked_in_at?->translatedFormat('Y-m-d H:i') ?? '-',
                $attendance?->method?->label() ?? '-',
                $attendance?->note ?? '',
            ];
        }

        $binary = $this->xlsx->build($event->name, $rows);
        $filename = 'absensi-'.Str::slug($event->name).'.xlsx';

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function eventPdf(Event $event): Response
    {
        $data = $this->recap->forEvent($event);
        $filename = 'absensi-'.Str::slug($event->name).'.pdf';

        $pdf = Pdf::loadView('exports.event-pdf', [
            'event' => $data['event'],
            'rows' => $data['rows'],
            'summary' => $data['summary'],
            'logoPath' => public_path('images/logo-malaka.png'),
            'organizationName' => Setting::organizationName(),
            'organizationSubtitle' => Setting::organizationSubtitle(),
        ])->setPaper('a4', 'portrait');

        return $pdf->download($filename);
    }

    public function periodExcel(Request $request): Response
    {
        [$period, $from, $to, $division] = $this->resolveFilters($request);
        $data = $this->recap->forPeriod($period, $from, $to, $division?->id);

        $header = ['NIM', 'Nama', 'Divisi'];
        foreach ($data['events'] as $event) {
            $header[] = $event->name.' ('.$event->check_in_opens_at->format('d/m').')';
        }
        $header[] = 'Hadir';
        $header[] = 'Terlambat';
        $header[] = 'Izin';
        $header[] = 'Sakit';
        $header[] = 'Alpa';
        $header[] = 'Persentase (%)';

        $rows = [$header];

        foreach ($data['rows'] as $row) {
            $line = [
                $row['user']->nim,
                $row['user']->name,
                $row['user']->division?->name ?? '-',
            ];

            foreach ($data['events'] as $event) {
                $status = $row['statuses'][$event->id] ?? null;
                $line[] = $status?->label() ?? '-';
            }

            $line[] = $row['hadir'];
            $line[] = $row['terlambat'];
            $line[] = $row['izin'];
            $line[] = $row['sakit'];
            $line[] = $row['alpa'];
            $line[] = $row['percentage'];

            $rows[] = $line;
        }

        $label = $period ? 'Rekap '.$period->name : 'Rekap Kehadiran';
        $binary = $this->xlsx->build($label, $rows);
        $filename = 'rekap-kehadiran-'.Str::slug($period?->name ?? 'semua').'.xlsx';

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function periodPdf(Request $request): Response
    {
        [$period, $from, $to, $division] = $this->resolveFilters($request);
        $data = $this->recap->forPeriod($period, $from, $to, $division?->id);
        $filename = 'rekap-kehadiran-'.Str::slug($period?->name ?? 'semua').'.pdf';

        $pdf = Pdf::loadView('exports.period-pdf', [
            'period' => $period,
            'from' => $from,
            'to' => $to,
            'division' => $division,
            'events' => $data['events'],
            'rows' => $data['rows'],
            'logoPath' => public_path('images/logo-malaka.png'),
            'organizationName' => Setting::organizationName(),
            'organizationSubtitle' => Setting::organizationSubtitle(),
        ])->setPaper('a4', 'landscape');

        return $pdf->download($filename);
    }

    /**
     * @return array{0: ?Period, 1: ?Carbon, 2: ?Carbon, 3: ?Division}
     */
    private function resolveFilters(Request $request): array
    {
        $period = $request->filled('period_id')
            ? Period::query()->find($request->integer('period_id'))
            : Period::query()->active()->first();

        $from = $request->filled('from') ? Carbon::parse((string) $request->string('from')) : null;
        $to = $request->filled('to') ? Carbon::parse((string) $request->string('to')) : null;
        $division = $request->filled('division_id')
            ? Division::query()->find($request->integer('division_id'))
            : null;

        return [$period, $from, $to, $division];
    }
}
