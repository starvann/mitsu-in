<?php

namespace App\Enums;

enum PeriodStatus: string implements HasLabel
{
    case BERJALAN = 'berjalan';
    case SELESAI = 'selesai';

    public function label(): string
    {
        return match ($this) {
            self::BERJALAN => 'Berjalan',
            self::SELESAI => 'Selesai',
        };
    }
}
