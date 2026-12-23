<?php

namespace App\Models;

use App\Enums\Gender;
use App\Enums\StudentPresence;
use App\Enums\StudentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Student extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const VISIBILITY_SCOPE = 'display_visibility';

    protected $guarded = ['id'];

    protected $casts = [
        'jenis_kelamin' => Gender::class,
        'status' => StudentStatus::class,
        'status_keberadaan' => StudentPresence::class,
        'tanggal_masuk' => 'date',
        'tanggal_lulus_job' => 'date',
        'pelunasan_amount' => 'integer',
        'package_settled_total' => 'integer',
        'fee_stage_1_paid_at' => 'datetime',
        'fee_stage_2_paid_at' => 'datetime',
        'archived_at' => 'datetime',
    ];

    public const DOCUMENT_FIELDS = [
        'dok_pas_foto' => 'Pas foto',
        'dok_ktp' => 'KTP',
        'dok_akta' => 'Akta',
        'dok_ijazah' => 'Ijazah',
        'dok_surat_izin_ortu' => 'Surat izin orang tua',
        'dok_mcu1' => 'MCU 1',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(self::VISIBILITY_SCOPE, function (Builder $query): void {
            if (auth()->user()?->role === User::ROLE_MARKETING) {
                return;
            }

            $query->where(function (Builder $query): void {
                $query->whereNull('students.user_id')
                    ->orWhereHas('user', fn (Builder $user) => $user->where('status', 'accepted'));
            });
        });

        static::saving(function (Student $student) {
            if ($student->isDirty('nis') || $student->nis === null) {
                $student->nis = trim((string) $student->nis);
            }
        });
    }

    public function scopeWhereNisCi(Builder $query, string $nis): Builder
    {
        return $query->whereRaw('LOWER(TRIM(nis)) = ?', [mb_strtolower(trim($nis))]);
    }

    public function hasLegacyDocumentUrl(string $field): bool
    {
        $value = (string) ($this->{$field} ?? '');

        return $value !== '' && (bool) preg_match('~^https?://~i', $value);
    }

    public function hasStoredDocument(string $field): bool
    {
        $value = (string) ($this->{$field} ?? '');

        return $value !== '' && ! preg_match('~^https?://~i', $value) && ! str_starts_with($value, 'data:');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(StudentPayment::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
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

    public function scopeVisibleForDisplay(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query->whereNull('students.user_id')
                ->orWhereHas('user', fn (Builder $user) => $user->where('status', 'accepted'));
        });
    }

    public function hasPendingAccount(): bool
    {
        return $this->user_id !== null && ($this->user?->status ?? 'pending') !== 'accepted';
    }

    public static function generateTemporaryNis(int $userId): string
    {
        $sequence = 1;
        $nis = 'REG-'.$userId;

        while (static::withoutGlobalScope(self::VISIBILITY_SCOPE)->withTrashed()->where('nis', $nis)->exists()) {
            $sequence++;
            $nis = 'REG-'.$userId.'-'.$sequence;
        }

        return $nis;
    }

    public function getPhotoUrlAttribute(): string
    {
        return $this->user?->photo_url ?? Storage::disk('public')->url('profiles/default.webp');
    }

    public function getEmailAttribute(): string
    {
        return $this->user?->email ?? '—';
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
