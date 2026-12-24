<?php

namespace App\Enums;

enum AttendanceMethod: string
{
    case Qr = 'qr';
    case Code = 'code';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Qr => 'Scan QR',
            self::Code => 'Kode manual',
            self::Manual => 'Koreksi BPH',
        };
    }
}
