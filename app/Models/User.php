<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Services\PublicFileService;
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
        return app(PublicFileService::class)->locate($this->gambar_profil) ?? 'profiles/default.webp';
    }

    public function getPhotoUrlAttribute(): string
    {
        $files = app(PublicFileService::class);

        if ($url = $files->url($this->gambar_profil)) {
            return $url;
        }

        $path = $files->normalize($this->gambar_profil);

        if ($path !== null && ! str_starts_with($path, 'profiles/default.')) {
            Log::warning('Foto profil hilang, memakai gambar default.', [
                'user_id' => $this->id,
                'path' => $path,
            ]);
        }

        return Storage::disk('public')->url('profiles/default.webp');
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'tanggal_lahir' => 'date',
        ];
    }
}
