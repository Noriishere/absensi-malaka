<?php

namespace App\Enums;

enum EventStatus: string
{
    case Upcoming = 'upcoming';
    case Open = 'open';
    case Closed = 'closed';

    /**
     * Human readable label shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Upcoming => 'Akan datang',
            self::Open => 'Absen dibuka',
            self::Closed => 'Selesai',
        };
    }

    /**
     * Tailwind badge classes matching MALAKA semantic status colors.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Upcoming => 'bg-slate-100 text-slate-700',
            self::Open => 'bg-emerald-50 text-emerald-800 ring-1 ring-emerald-600/20',
            self::Closed => 'bg-slate-100 text-slate-600',
        };
    }
}
