<?php

namespace App\Enums;

enum ClassStatus: string implements HasLabel
{
    case AKTIF = 'aktif';
    case SELESAI = 'selesai';

    public function label(): string
    {
        return match ($this) {
            self::AKTIF => 'Aktif',
            self::SELESAI => 'Selesai',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::AKTIF => 'badge-ok',
            self::SELESAI => 'badge-muted',
        };
    }
}
