<?php

namespace App\Models;

use App\Enums\PeriodStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssessmentPeriod extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'status' => PeriodStatus::class,
        'locked_at' => 'datetime',
    ];

    public function archivedExamScores()
    {
        return $this->hasMany(ArchivedExamScore::class, 'period_id');
    }

    public function archivedChapterScores()
    {
        return $this->hasMany(ArchivedChapterScore::class, 'period_id');
    }

    public function lockedBy()
    {
        return $this->belongsTo(User::class, 'locked_by');
    }

    public function isLocked(): bool
    {
        return $this->status === PeriodStatus::SELESAI;
    }
}
