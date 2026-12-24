<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Present = 'hadir';
    case Late = 'terlambat';
    case Excused = 'izin';
    case Sick = 'sakit';
    case Absent = 'alpa';

    public function label(): string
    {
        return match ($this) {
            self::Present => 'Hadir',
            self::Late => 'Terlambat',
            self::Excused => 'Izin',
            self::Sick => 'Sakit',
            self::Absent => 'Alpa',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Present => 'bg-emerald-50 text-emerald-800 ring-1 ring-emerald-600/20',
            self::Late => 'bg-amber-50 text-amber-800 ring-1 ring-amber-600/20',
            self::Excused => 'bg-brand-50 text-brand-800 ring-1 ring-brand-600/20',
            self::Sick => 'bg-slate-100 text-slate-700',
            self::Absent => 'bg-red-50 text-red-800 ring-1 ring-red-600/20',
        };
    }
}
