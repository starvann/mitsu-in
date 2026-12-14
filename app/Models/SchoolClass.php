<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SchoolClass extends Model
{
    use HasFactory;

    protected $table = 'classes';

    protected $guarded = ['id'];

    protected $casts = [
        'tanggal_mulai' => 'date',
    ];

    public function students()
    {
        return $this->hasMany(Student::class, 'kelas_id');
    }

    public function examTypes()
    {
        return $this->hasMany(ExamType::class, 'kelas_id');
    }
}
