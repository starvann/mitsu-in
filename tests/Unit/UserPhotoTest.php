<?php

namespace Tests\Unit;

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserPhotoTest extends TestCase
{
    public function test_photo_url_falls_back_to_default_when_file_missing(): void
    {
        Storage::fake('public');

        $user = new User(['gambar_profil' => 'profiles/ghost.png']);

        $this->assertSame('profiles/default.webp', $user->photoPath());
        $this->assertSame('/storage/profiles/default.webp', $user->photo_url);
    }

    public function test_photo_path_strips_legacy_assets_prefix(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('profiles/aku.png', 'x');

        $user = new User(['gambar_profil' => 'assets/profiles/aku.png']);

        $this->assertSame('profiles/aku.png', $user->photoPath());
    }
}
