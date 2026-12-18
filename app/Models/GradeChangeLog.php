<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GradeChangeLog extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = [
        'before' => 'array',
        'after' => 'array',
        'konteks' => 'array',
        'nilai_lama' => 'decimal:2',
        'nilai_baru' => 'decimal:2',
        'bab' => 'integer',
        'percobaan' => 'integer',
        'created_at' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    public function changedBy()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public function examType()
    {
        return $this->belongsTo(ExamType::class);
    }

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class, 'kelas_id');
    }
}
