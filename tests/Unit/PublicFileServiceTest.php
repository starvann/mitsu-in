<?php

namespace Tests\Unit;

use App\Services\PublicFileService;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicFileServiceTest extends TestCase
{
    private function service(): PublicFileService
    {
        return app(PublicFileService::class);
    }

    public function test_normalize_cleans_legacy_and_modern_paths(): void
    {
        $service = $this->service();

        $this->assertSame('profiles/a.png', $service->normalize('assets/profiles/a.png'));
        $this->assertSame('presence_docs/b.jpg', $service->normalize('storage/presence_docs/b.jpg'));
        $this->assertSame('payment_proofs/c.png', $service->normalize('https://host/storage/payment_proofs/c.png'));
        $this->assertSame('profiles/default.webp', $service->normalize('default.webp'));
        $this->assertNull($service->normalize(''));
        $this->assertNull($service->normalize('../etc/passwd'));
        $this->assertNull($service->normalize('secrets/a.png'));
    }

    public function test_url_prefers_public_storage(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('profiles/a.png', 'x');

        $this->assertSame('/storage/profiles/a.png', $this->service()->url('assets/profiles/a.png'));
    }

    public function test_url_falls_back_to_legacy_assets_directory(): void
    {
        Storage::fake('public');

        $rel = 'profiles/legacy-'.uniqid().'.png';
        $legacy = public_path('assets/'.$rel);
        @mkdir(dirname($legacy), 0755, true);
        file_put_contents($legacy, 'x');

        try {
            $this->assertSame(url('assets/'.$rel), $this->service()->url($rel));
        } finally {
            @unlink($legacy);
        }
    }

    public function test_url_returns_null_when_missing_everywhere(): void
    {
        Storage::fake('public');

        $this->assertNull($this->service()->url('profiles/nope.png'));
    }
}
