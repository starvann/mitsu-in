<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExamScore extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'nilai' => 'decimal:2',
        'percobaan' => 'integer',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function examType()
    {
        return $this->belongsTo(ExamType::class);
    }

    public function period()
    {
        return $this->belongsTo(AssessmentPeriod::class, 'period_id');
    }

    public function enteredBy()
    {
        return $this->belongsTo(User::class, 'diinput_oleh');
    }
}
