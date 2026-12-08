<?php

namespace App\Enums;

enum StudentPresence: string implements HasLabel
{
    case MASIH_DI_INDONESIA = 'Masih di Indonesia';
    case MASIH_DI_JEPANG = 'Masih di Jepang';
    case SUDAH_DI_INDONESIA = 'Sudah di Indonesia';

    public function label(): string
    {
        return $this->value;
    }
}
