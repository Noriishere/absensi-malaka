<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Kehadiran UKM MALAKA</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #0f172a; }
        .header { border-bottom: 2px solid #2c61a7; padding-bottom: 8px; margin-bottom: 12px; }
        .header-table { width: 100%; border-collapse: collapse; }
        .header-table td { vertical-align: middle; }
        .logo { width: 52px; height: 52px; }
        .org-name { font-size: 14px; font-weight: bold; color: #0f172a; margin: 0; }
        .org-sub { font-size: 10px; color: #475569; margin: 2px 0 0; }
        .doc-title { font-size: 12px; font-weight: bold; margin: 8px 0 3px; color: #2c61a7; }
        .meta { font-size: 9px; color: #334155; margin: 0 0 10px; }
        table.matrix { width: 100%; border-collapse: collapse; }
        table.matrix th { background: #2c61a7; color: #ffffff; text-align: left; padding: 5px 6px; font-size: 9px; }
        table.matrix td { border-bottom: 1px solid #e2e8f0; padding: 5px 6px; font-size: 9px; }
        .num { text-align: center; }
        .footer { margin-top: 14px; font-size: 9px; color: #64748b; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td style="width: 62px;">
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

    <p class="doc-title">Rekap Kehadiran Anggota {{ $period ? 'Periode '.$period->name : '' }}</p>
    <p class="meta">
        Total kegiatan: {{ $events->count() }}
        @if ($division) | Divisi: {{ $division->name }} @endif
        @if ($from || $to)
            | Rentang: {{ $from?->translatedFormat('j M Y') ?? 'Awal' }} s.d. {{ $to?->translatedFormat('j M Y') ?? 'Akhir' }}
        @endif
    </p>

    <table class="matrix">
        <thead>
            <tr>
                <th style="width: 24px;">No</th>
                <th style="width: 85px;">NIM</th>
                <th>Nama</th>
                <th style="width: 80px;">Divisi</th>
                <th class="num" style="width: 44px;">Hadir</th>
                <th class="num" style="width: 52px;">Terlambat</th>
                <th class="num" style="width: 36px;">Izin</th>
                <th class="num" style="width: 40px;">Sakit</th>
                <th class="num" style="width: 38px;">Alpa</th>
                <th class="num" style="width: 58px;">Kehadiran</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $index => $row)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $row['user']->nim }}</td>
                    <td>{{ $row['user']->name }}</td>
                    <td>{{ $row['user']->division?->name ?? '-' }}</td>
                    <td class="num">{{ $row['hadir'] }}</td>
                    <td class="num">{{ $row['terlambat'] }}</td>
                    <td class="num">{{ $row['izin'] }}</td>
                    <td class="num">{{ $row['sakit'] }}</td>
                    <td class="num">{{ $row['alpa'] }}</td>
                    <td class="num">{{ $row['percentage'] }}%</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p class="footer">Dicetak {{ now()->translatedFormat('j F Y H:i') }} WIB</p>
</body>
</html>
