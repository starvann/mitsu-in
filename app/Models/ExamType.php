<?php

namespace App\Models;

use App\Enums\AssessmentCategory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExamType extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'kategori' => AssessmentCategory::class,
        'aktif' => 'boolean',
    ];

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class, 'kelas_id');
    }

    public function scores()
    {
        return $this->hasMany(ExamScore::class);
    }
}
