<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserDetail extends Model
{
    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $guarded = ['id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    protected function casts(): array
    {
        return [
            'pendidikan' => 'array',
            'struktur_keluarga' => 'array',
            'relasi_di_jepang' => 'array',
            'pengalaman' => 'array',
        ];
    }
}
