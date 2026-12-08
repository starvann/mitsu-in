<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MonthlyAttendance extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'periode' => 'date',
        'total_hari' => 'integer',
        'hadir' => 'integer',
        'sakit' => 'integer',
        'izin' => 'integer',
        'darurat' => 'integer',
        'alpha' => 'integer',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function recordedBy()
    {
        return $this->belongsTo(User::class, 'diinput_oleh');
    }
}
