<?php

namespace App\Models;

use App\Enums\ViolationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Violation extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'tanggal' => 'date',
        'status_tindakan' => ViolationStatus::class,
        'poin' => 'integer',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function recordedBy()
    {
        return $this->belongsTo(User::class, 'diinput_oleh');
    }

    public function scopeDihitung($query)
    {
        return $query->where('status_tindakan', '!=', ViolationStatus::DIBATALKAN->value);
    }
}
