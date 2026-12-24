<?php

namespace App\Enums;

enum Role: string
{
    case User = 'user';
    case Admin = 'admin';
    case SuperAdmin = 'super_admin';

    /**
     * Human readable label shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::User => 'Anggota',
            self::Admin => 'BPH',
            self::SuperAdmin => 'Super Admin',
        };
    }
}
