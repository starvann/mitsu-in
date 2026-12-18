<?php

namespace App\Models;

use App\Enums\ClassStatus;
use App\Services\Academic\AssessmentConfigService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SchoolClass extends Model
{
    use HasFactory;

    protected $table = 'classes';

    protected $guarded = ['id'];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'status' => ClassStatus::class,
    ];

    protected static function booted(): void
    {
        static::created(function (SchoolClass $class): void {
            app(AssessmentConfigService::class)->ensureUjikomForClass($class);
        });
    }

    public function students()
    {
        return $this->hasMany(Student::class, 'kelas_id');
    }

    public function examTypes()
    {
        return $this->hasMany(ExamType::class, 'kelas_id');
    }

    public function shikenTypes()
    {
        return $this->hasMany(ExamType::class, 'kelas_id')
            ->where('kategori', 'shiken')
            ->orderBy('urutan')
            ->orderBy('id');
    }

    public function ujikomTypes()
    {
        return $this->hasMany(ExamType::class, 'kelas_id')
            ->where('kategori', 'ujikom')
            ->orderBy('slot')
            ->orderBy('id');
    }

    public function statusLogs()
    {
        return $this->hasMany(ClassStatusLog::class, 'class_id')->latest('created_at');
    }

    public function isSelesai(): bool
    {
        return $this->status === ClassStatus::SELESAI;
    }

    public function isAktif(): bool
    {
        return $this->status !== ClassStatus::SELESAI;
    }

    public function scopeAktif($query)
    {
        return $query->where('status', ClassStatus::AKTIF->value);
    }

    public function scopeChronological($query)
    {
        return $query
            ->orderByRaw('tanggal_mulai IS NULL')
            ->orderBy('tanggal_mulai')
            ->orderBy('nama');
    }
}
