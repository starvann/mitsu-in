<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $guarded = [
        'id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function presences()
    {
        return $this->hasMany(Presence::class);
    }

    public function userDetail()
    {
        return $this->hasOne(UserDetail::class);
    }

    public function examResults()
    {
        return $this->hasMany(ExamResult::class);
    }

    public function paymentProof()
    {
        return $this->hasOne(PaymentProof::class);
    }

    public function studentProfile()
    {
        return $this->hasOne(Student::class)->withTrashed();
    }

    public function umur(): Attribute
    {
        return Attribute::make(get: fn () => $this->tanggal_lahir?->age);
    }

    /**
     * Path foto profil relatif ke disk "public" (public/storage).
     * Menormalkan nilai lama yang menyimpan prefix "assets/", dan jatuh ke
     * default.webp kalau file tidak ada.
     */
    public function photoPath(): string
    {
        $path = ltrim((string) preg_replace('#^assets/#', '', (string) $this->gambar_profil), '/');

        if ($path !== '' && Storage::disk('public')->exists($path)) {
            return $path;
        }

        if ($path !== '') {
            Log::warning('Foto profil hilang, memakai gambar default.', [
                'user_id' => $this->id,
                'path' => $path,
            ]);
        }

        return 'profiles/default.webp';
    }

    public function getPhotoUrlAttribute(): string
    {
        return Storage::disk('public')->url($this->photoPath());
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'tanggal_lahir' => 'date',
        ];
    }
}
