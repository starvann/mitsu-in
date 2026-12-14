<?php

namespace App\Models;

use App\Enums\AssessmentCategory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChapterScore extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'kategori' => AssessmentCategory::class,
        'nilai' => 'decimal:2',
        'bab' => 'integer',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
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
