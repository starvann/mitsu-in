<?php

namespace App\Enums;

enum AttendanceSource: string implements HasLabel
{
    case QR = 'qr';
    case PENGAJUAN = 'pengajuan';
    case MANUAL = 'manual';
    case AUTO = 'auto';
    case LEGACY = 'legacy';

    public function label(): string
    {
        return match ($this) {
            self::QR => 'QR',
            self::PENGAJUAN => 'Pengajuan Siswa',
            self::MANUAL => 'Manual',
            self::AUTO => 'Otomatis',
            self::LEGACY => 'Presensi Lama',
        };
    }

    /**
     * Prioritas saat dua sumber menulis tanggal yang sama:
     * manual (staf) > pengajuan (siswa) > qr (scan) > auto (alpha) > legacy.
     */
    public function rank(): int
    {
        return match ($this) {
            self::MANUAL => 4,
            self::PENGAJUAN => 3,
            self::QR => 2,
            self::AUTO => 1,
            self::LEGACY => 0,
        };
    }
}
