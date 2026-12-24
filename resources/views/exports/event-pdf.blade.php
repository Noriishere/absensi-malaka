<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Daftar Hadir {{ $event->name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0f172a; }
        .header { border-bottom: 2px solid #2c61a7; padding-bottom: 10px; margin-bottom: 14px; }
        .header-table { width: 100%; border-collapse: collapse; }
        .header-table td { vertical-align: middle; }
        .logo { width: 56px; height: 56px; }
        .org-name { font-size: 15px; font-weight: bold; color: #0f172a; margin: 0; }
        .org-sub { font-size: 10px; color: #475569; margin: 2px 0 0; }
        .doc-title { font-size: 13px; font-weight: bold; margin: 10px 0 4px; color: #2c61a7; }
        .meta { font-size: 10px; color: #334155; margin: 0 0 12px; }
        .summary { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .summary td { border: 1px solid #cbd5e1; padding: 6px; text-align: center; font-size: 10px; }
        .summary strong { display: block; font-size: 13px; color: #0f172a; }
        table.roster { width: 100%; border-collapse: collapse; }
        table.roster th { background: #2c61a7; color: #ffffff; text-align: left; padding: 6px 8px; font-size: 10px; }
        table.roster td { border-bottom: 1px solid #e2e8f0; padding: 6px 8px; font-size: 10px; }
        .footer { margin-top: 16px; font-size: 9px; color: #64748b; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td style="width: 68px;">
                    @if (file_exists($logoPath))
                        <img src="{{ $logoPath }}" alt="Logo MALAKA" class="logo">
                    @endif
                </td>
                <td>
                    <p class="org-name">{{ $organizationName }}</p>
                    <p class="org-sub">{{ $organizationSubtitle }}</p>
                </td>
            </tr>
        </table>
    </div>

    <p class="doc-title">Daftar Hadir: {{ $event->name }}</p>
    <p class="meta">
        Tanggal: {{ $event->check_in_opens_at->translatedFormat('l, j F Y H:i') }} WIB |
        Lokasi: {{ $event->location }} |
        Periode: {{ $event->period->name }}
    </p>

    <table class="summary">
        <tr>
            <td>Hadir <strong>{{ $summary['hadir'] }}</strong></td>
            <td>Terlambat <strong>{{ $summary['terlambat'] }}</strong></td>
            <td>Izin <strong>{{ $summary['izin'] }}</strong></td>
            <td>Sakit <strong>{{ $summary['sakit'] }}</strong></td>
            <td>Alpa <strong>{{ $summary['alpa'] }}</strong></td>
            <td>Belum absen <strong>{{ $summary['belum'] }}</strong></td>
        </tr>
    </table>

    <table class="roster">
        <thead>
            <tr>
                <th style="width: 28px;">No</th>
                <th style="width: 95px;">NIM</th>
                <th>Nama</th>
                <th style="width: 95px;">Divisi</th>
                <th style="width: 75px;">Status</th>
                <th style="width: 55px;">Jam</th>
                <th>Catatan</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $index => $row)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $row['user']->nim }}</td>
                    <td>{{ $row['user']->name }}</td>
                    <td>{{ $row['user']->division?->name ?? '-' }}</td>
                    <td>{{ $row['attendance']?->status?->label() ?? 'Belum absen' }}</td>
                    <td>{{ $row['attendance']?->checked_in_at?->format('H:i') ?? '-' }}</td>
                    <td>{{ $row['attendance']?->note ?? '' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p class="footer">Dicetak {{ now()->translatedFormat('j F Y H:i') }} WIB</p>
</body>
</html>
