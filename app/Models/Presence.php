<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Presence extends Model
{
    protected $guarded = ['id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getDocUrlAttribute(): ?string
    {
        return $this->doc_xtra
          ? Storage::disk('public')->url(preg_replace('#^assets/#', '', $this->doc_xtra))
          : null;
    }

    public function scopePeriod($query, $date, $date1)
    {
        return $query->whereYear('created_at', $date->year)->whereMonth('created_at', $date1->month);
    }
}
