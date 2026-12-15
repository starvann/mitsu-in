<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MigrateLegacyUploadsTest extends TestCase
{
    use RefreshDatabase;

    private function legacyFile(string $rel): string
    {
        $path = public_path('assets/'.$rel);
        @mkdir(dirname($path), 0755, true);
        file_put_contents($path, 'legacy-bytes');

        return $path;
    }

    public function test_moves_legacy_file_and_updates_db(): void
    {
        $rel = 'profiles/test-'.uniqid().'.png';
        $legacy = $this->legacyFile($rel);
        $target = public_path('storage/'.$rel);

        $user = User::factory()->create(['gambar_profil' => 'assets/'.$rel]);

        try {
            $this->artisan('app:migrate-legacy-uploads', ['--only' => 'users'])->assertExitCode(0);

            $this->assertFileExists($target);
            $this->assertFileDoesNotExist($legacy);
            $this->assertSame($rel, $user->fresh()->gambar_profil);
        } finally {
            @unlink($legacy);
            @unlink($target);
        }
    }

    public function test_dry_run_does_not_change_anything(): void
    {
        $rel = 'profiles/test-'.uniqid().'.png';
        $legacy = $this->legacyFile($rel);
        $target = public_path('storage/'.$rel);

        $user = User::factory()->create(['gambar_profil' => 'assets/'.$rel]);

        try {
            $this->artisan('app:migrate-legacy-uploads', ['--only' => 'users', '--dry-run' => true])
                ->assertExitCode(0);

            $this->assertFileExists($legacy);
            $this->assertFileDoesNotExist($target);
            $this->assertSame('assets/'.$rel, $user->fresh()->gambar_profil);
        } finally {
            @unlink($legacy);
            @unlink($target);
        }
    }
}
