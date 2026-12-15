<?php

namespace App\Models;

use App\Services\PublicFileService;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class Presence extends Model
{
    protected $guarded = ['id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getDocUrlAttribute(): ?string
    {
        return app(PublicFileService::class)->url($this->doc_xtra);
    }

    public function scopePeriod($query, CarbonInterface $month)
    {
        return $query
            ->whereYear('created_at', $month->year)
            ->whereMonth('created_at', $month->month);
    }
}
