<?php

namespace App\Models;

use App\Services\PublicFileService;
use Illuminate\Database\Eloquent\Model;

class PaymentProof extends Model
{
    protected $guarded = ['id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getFileUrlAttribute(): ?string
    {
        return app(PublicFileService::class)->url($this->file);
    }
}
