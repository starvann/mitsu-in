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

    public const ROLE_SUPERADMIN = 'superadmin';

    public const ROLE_AKADEMIK = 'admin_akademik';

    public const ROLE_MARKETING = 'admin_marketing';

    public const ROLE_FINANCE = 'admin_finance';

    public const ROLE_JOBPLACEMENT = 'admin_jobplacement';

    public const ROLE_STUDENT = 'stdn';

    public const ROLE_REFERRER = 'refl';

    public const ROLE_SENSEI = 'sensei';

    public const ADMIN_ROLES = [
        self::ROLE_SUPERADMIN,
        self::ROLE_AKADEMIK,
        self::ROLE_MARKETING,
        self::ROLE_FINANCE,
        self::ROLE_JOBPLACEMENT,
    ];

    public const ROLE_LABELS = [
        self::ROLE_SUPERADMIN => 'Superadmin',
        self::ROLE_AKADEMIK => 'Admin Akademik',
        self::ROLE_MARKETING => 'Admin Marketing',
        self::ROLE_FINANCE => 'Admin Finance',
        self::ROLE_JOBPLACEMENT => 'Admin Jobplacement',
        self::ROLE_STUDENT => 'Siswa',
        self::ROLE_REFERRER => 'Referrer',
        self::ROLE_SENSEI => 'Sensei',
    ];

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

    public function payments()
    {
        return $this->hasMany(StudentPayment::class);
    }

    public function referrer()
    {
        return $this->belongsTo(User::class, 'referrer_id');
    }

    public function referrals()
    {
        return $this->hasMany(User::class, 'referrer_id');
    }

    public function studentProfile()
    {
        return $this->hasOne(Student::class)->withTrashed();
    }

    public function isAdminRole(): bool
    {
        return in_array($this->role, self::ADMIN_ROLES, true);
    }

    public function roleLabel(): string
    {
        return self::ROLE_LABELS[$this->role] ?? ucfirst((string) $this->role);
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
            'pelunasan_amount' => 'integer',
            'fee_stage_1_paid_at' => 'datetime',
            'fee_stage_2_paid_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }
}
