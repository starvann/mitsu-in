<?php

namespace App\Enums;

enum JobStatus: string implements HasLabel
{
    case BELUM_IKUT = 'Belum Ikut';
    case TAHAP_WAWANCARA = 'Tahap Wawancara';
    case LOLOS_JOB = 'Lolos Job';
    case MENUNGGU_COE = 'Menunggu COE';
    case GAGAL_REINTERVIEW = 'Gagal / Re-interview';

    public function label(): string
    {
        return $this->value;
    }
}
