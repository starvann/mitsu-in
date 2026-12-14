<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RunningSession extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'tanggal' => 'date',
        'bulan' => 'date',
        'jarak_km' => 'decimal:2',
        'waktu_menit' => 'decimal:2',
        'kecepatan_kmh' => 'decimal:2',
        'minggu' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (RunningSession $session) {
            if ($session->tanggal) {
                $session->bulan = $session->tanggal->copy()->startOfMonth()->toDateString();
            }
        });
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function recordedBy()
    {
        return $this->belongsTo(User::class, 'diinput_oleh');
    }
}
