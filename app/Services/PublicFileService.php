<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Menyelesaikan path berkas publik yang mungkin berasal dari skema lama
 * (`public/assets/...`) atau skema baru (`public/storage/...`).
 */
class PublicFileService
{
    /**
     * Folder yang diizinkan pada disk "public".
     *
     * @var array<int, string>
     */
    public const DIRS = ['profiles', 'presence_docs', 'payment_proofs', 'branding'];

    /**
     * Ubah nilai kolom lama menjadi path relatif bersih terhadap disk "public".
     */
    public function normalize(?string $path): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }

        $path = preg_replace('#^https?://[^/]+/#', '', $path) ?? $path;
        $path = preg_replace('#^/?storage/#', '', $path) ?? $path;
        $path = preg_replace('#^assets/#', '', $path) ?? $path;
        $path = ltrim($path, '/');

        if ($path === '' || str_contains($path, '..')) {
            return null;
        }

        if (! str_contains($path, '/')) {
            $path = 'profiles/'.$path;
        }

        return in_array(explode('/', $path)[0], self::DIRS, true) ? $path : null;
    }

    /**
     * Path relatif yang benar-benar ada (storage baru atau lokasi lama).
     */
    public function locate(?string $path): ?string
    {
        $rel = $this->normalize($path);

        if ($rel === null) {
            return null;
        }

        if (Storage::disk('public')->exists($rel) || is_file(public_path('assets/'.$rel))) {
            return $rel;
        }

        return null;
    }

    /**
     * URL publik berkas, atau null bila tidak ditemukan di mana pun.
     */
    public function url(?string $path): ?string
    {
        $rel = $this->normalize($path);

        if ($rel === null) {
            return null;
        }

        if (Storage::disk('public')->exists($rel)) {
            return Storage::disk('public')->url($rel);
        }

        if (is_file(public_path('assets/'.$rel))) {
            if (! str_starts_with($rel, 'profiles/default.')) {
                Log::warning('Berkas masih di lokasi lama (assets/).', ['path' => $rel]);
            }

            return url('assets/'.$rel);
        }

        return null;
    }

    /**
     * Hapus berkas dari kedua lokasi (baru dan lama).
     */
    public function delete(?string $path): void
    {
        $rel = $this->normalize($path);

        if ($rel === null) {
            return;
        }

        Storage::disk('public')->delete($rel);

        $legacy = public_path('assets/'.$rel);

        if (is_file($legacy)) {
            @unlink($legacy);
        }
    }
}
