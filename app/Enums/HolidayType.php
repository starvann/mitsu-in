<?php

namespace App\Enums;

enum HolidayType: string implements HasLabel
{
    case Holiday = 'holiday';
    case Leave = 'leave';

    public function label(): string
    {
        return match ($this) {
            self::Holiday => 'Hari Libur',
            self::Leave => 'Cuti Bersama',
        };
    }
}
