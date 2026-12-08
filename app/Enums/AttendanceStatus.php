<?php

namespace App\Enums;

enum AttendanceStatus: string implements HasLabel
{
    case HADIR = 'hadir';
    case SAKIT = 'sakit';
    case IZIN = 'izin';
    case DARURAT = 'darurat';
    case ALPHA = 'alpha';

    public function label(): string
    {
        return match ($this) {
            self::HADIR => 'Hadir',
            self::SAKIT => 'Sakit',
            self::IZIN => 'Izin',
            self::DARURAT => 'Darurat',
            self::ALPHA => 'Alpha',
        };
    }
}
