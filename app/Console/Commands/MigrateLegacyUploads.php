<?php

namespace App\Console\Commands;

use App\Models\AppSetting;
use App\Models\PaymentProof;
use App\Models\Presence;
use App\Models\User;
use App\Services\BrandingService;
use App\Services\PublicFileService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class MigrateLegacyUploads extends Command
{
    protected $signature = 'app:migrate-legacy-uploads
        {--dry-run : Tampilkan rencana tanpa memindahkan berkas atau mengubah DB}
        {--only= : Batasi ke users,presences,payment_proofs,branding}';

    protected $description = 'Pindahkan berkas upload lama (public/assets) ke public/storage dan rapikan path di DB.';

    /**
     * @var array<string, int>
     */
    private array $stats = ['moved' => 0, 'ok' => 0, 'db' => 0, 'missing' => 0];

    public function handle(PublicFileService $files): int
    {
        $only = array_filter(array_map('trim', explode(',', (string) $this->option('only'))));
        $dry = (bool) $this->option('dry-run');
        $targets = $only === [] ? ['users', 'presences', 'payment_proofs', 'branding'] : $only;

        foreach ($targets as $target) {
            match ($target) {
                'users' => $this->migrateUsers($files, $dry),
                'presences' => $this->migrateColumn($files, $dry, 'presences', 'doc_xtra'),
                'payment_proofs' => $this->migrateColumn($files, $dry, 'payment_proofs', 'file'),
                'branding' => $this->migrateBranding($files, $dry),
                default => $this->warn("Target tidak dikenal: {$target}"),
            };
        }

        $this->newLine();
        $this->info(sprintf(
            '%s dipindah · %d sudah-ok · %d hanya DB · %d hilang',
            $this->stats['moved'],
            $this->stats['ok'],
            $this->stats['db'],
            $this->stats['missing'],
        ));

        if ($dry) {
            $this->comment('Dry-run: tidak ada perubahan.');
        }

        return self::SUCCESS;
    }

    private function migrateUsers(PublicFileService $files, bool $dry): void
    {
        User::query()->whereNotNull('gambar_profil')->eachById(function (User $user) use ($files, $dry): void {
            $clean = $this->process($files, $dry, $user->gambar_profil);

            if ($clean !== null && $clean !== $user->gambar_profil) {
                if (! $dry) {
                    $user->forceFill(['gambar_profil' => $clean])->saveQuietly();
                }

                $this->stats['db']++;
            }
        });
    }

    private function migrateColumn(PublicFileService $files, bool $dry, string $table, string $column): void
    {
        $model = match ($table) {
            'presences' => Presence::class,
            'payment_proofs' => PaymentProof::class,
        };

        $model::query()->whereNotNull($column)->eachById(function ($row) use ($files, $dry, $column): void {
            $clean = $this->process($files, $dry, $row->{$column});

            if ($clean !== null && $clean !== $row->{$column}) {
                if (! $dry) {
                    $row->forceFill([$column => $clean])->saveQuietly();
                }

                $this->stats['db']++;
            }
        });
    }

    private function migrateBranding(PublicFileService $files, bool $dry): void
    {
        $setting = AppSetting::query()->where('key', 'branding')->first();

        if ($setting === null || ! is_array($setting->value)) {
            return;
        }

        $logo = $setting->value['logo_path'] ?? null;
        $clean = $this->process($files, $dry, $logo);

        if ($clean !== null && $clean !== $logo) {
            $value = $setting->value;
            $value['logo_path'] = $clean;

            if (! $dry) {
                $setting->forceFill(['value' => $value])->save();
                Cache::forget(BrandingService::CACHE_KEY);
            }

            $this->stats['db']++;
        }
    }

    /**
     * Pindahkan satu berkas dan kembalikan path bersih (atau null bila tidak valid).
     */
    private function process(PublicFileService $files, bool $dry, ?string $raw): ?string
    {
        $rel = $files->normalize($raw);

        if ($rel === null) {
            return null;
        }

        $target = Storage::disk('public')->path($rel);

        if (is_file($target)) {
            $this->stats['ok']++;

            return $rel;
        }

        $sources = [public_path('assets/'.$rel), storage_path('app/public/'.$rel)];

        foreach ($sources as $source) {
            if (! is_file($source)) {
                continue;
            }

            $this->line("  pindah {$source} → {$target}");

            if (! $dry) {
                if (! is_dir(dirname($target))) {
                    @mkdir(dirname($target), 0755, true);
                }

                if (! @rename($source, $target)) {
                    @copy($source, $target);
                    @unlink($source);
                }
            }

            $this->stats['moved']++;

            return $rel;
        }

        $this->stats['missing']++;
        $this->warn("  hilang: {$rel}");

        return $rel;
    }
}
