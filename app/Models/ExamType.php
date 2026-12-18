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
        'slot' => 'integer',
    ];

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class, 'kelas_id');
    }

    public function scores()
    {
        return $this->hasMany(ExamScore::class);
    }

    public function isShiken(): bool
    {
        return $this->kategori === AssessmentCategory::SHIKEN;
    }

    public function isUjikom(): bool
    {
        return $this->kategori === AssessmentCategory::UJIKOM;
    }

    public function hasRange(): bool
    {
        return $this->bab_awal !== null && $this->bab_akhir !== null;
    }

    public function rangeLabel(): ?string
    {
        return $this->hasRange() ? 'Bab '.$this->bab_awal.'–'.$this->bab_akhir : null;
    }

    public function displayLabel(): string
    {
        if ($this->isUjikom()) {
            return 'Ujikom '.($this->slot ?: $this->urutan ?: 1);
        }

        return $this->label;
    }
}
