<?php

namespace App\Models;

use App\Enums\Gender;
use App\Enums\StudentPresence;
use App\Enums\StudentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'jenis_kelamin' => Gender::class,
        'status' => StudentStatus::class,
        'status_keberadaan' => StudentPresence::class,
        'tanggal_masuk' => 'date',
        'tanggal_lulus_job' => 'date',
    ];

    protected static function booted(): void
    {
        static::saving(function (Student $student) {
            if ($student->isDirty('tanggal_masuk') && $student->tanggal_masuk) {
                $student->kelompok_impor = $student->tanggal_masuk
                    ->copy()
                    ->locale('id')
                    ->translatedFormat('F Y');
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class, 'kelas_id');
    }

    public function examScores()
    {
        return $this->hasMany(ExamScore::class);
    }

    public function chapterScores()
    {
        return $this->hasMany(ChapterScore::class);
    }

    public function attendances()
    {
        return $this->hasMany(StudentAttendance::class);
    }

    public function monthlyAttendances()
    {
        return $this->hasMany(MonthlyAttendance::class);
    }

    public function violations()
    {
        return $this->hasMany(Violation::class);
    }

    public function runningSessions()
    {
        return $this->hasMany(RunningSession::class);
    }

    public function jft()
    {
        return $this->hasOne(JftAchievement::class);
    }

    public function job()
    {
        return $this->hasOne(JobAchievement::class);
    }

    public function gradeChangeLogs()
    {
        return $this->hasMany(GradeChangeLog::class);
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', StudentStatus::AKTIF->value);
    }

    public function scopeKelas(Builder $query, $kelasId): Builder
    {
        return $query->where('kelas_id', $kelasId);
    }

    public function scopeCari(Builder $query, ?string $keyword): Builder
    {
        if (! $keyword) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($keyword) {
            $q->where('nama', 'like', '%'.$keyword.'%')
                ->orWhere('nis', 'like', '%'.$keyword.'%');
        });
    }

    public function namaKelas(): string
    {
        return $this->schoolClass?->nama ?? 'Belum Ada Kelas';
    }
}
