<?php

namespace App\Enums;

enum AttendanceSource: string implements HasLabel
{
    case QR = 'qr';
    case MANUAL = 'manual';
    case AUTO = 'auto';

    public function label(): string
    {
        return match ($this) {
            self::QR => 'QR',
            self::MANUAL => 'Manual',
            self::AUTO => 'Otomatis',
        };
    }
}
