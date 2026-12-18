<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArchivedChapterScore extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = [
        'original_created_at' => 'datetime',
        'original_updated_at' => 'datetime',
        'archived_at' => 'datetime',
    ];
}
