<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JftAchievement extends Model
{
    use HasFactory;

    protected $primaryKey = 'student_id';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $guarded = [];

    protected $casts = [
        'tanggal_ujian' => 'date',
        'poin' => 'integer',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
