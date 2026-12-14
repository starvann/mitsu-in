<?php

namespace App\Enums;

enum ViolationStatus: string implements HasLabel
{
    case SEDANG_BERJALAN = 'Sedang Berjalan';
    case SELESAI = 'Selesai';
    case DIBATALKAN = 'Dibatalkan';

    public function label(): string
    {
        return $this->value;
    }
}
