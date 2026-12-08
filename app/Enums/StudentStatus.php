<?php

namespace App\Enums;

enum StudentStatus: string implements HasLabel
{
    case AKTIF = 'Aktif';
    case NON_AKTIF = 'Non Aktif';
    case KELUAR = 'Keluar';
    case LOLOS_JOB = 'Lolos Job';

    public function label(): string
    {
        return $this->value;
    }
}
