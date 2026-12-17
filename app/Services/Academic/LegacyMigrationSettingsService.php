<?php

namespace App\Services\Academic;

use App\Models\AppSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class LegacyMigrationSettingsService
{
    public const CACHE_KEY = 'app.legacy_migration_settings';

    public const SETTING_KEY = 'legacy_migration_settings';

    /**
     * @var array<string, mixed>
     */
    public const DEFAULTS = [
        'allow_reimport' => true,
    ];

    /**
     * @return array<string, mixed>
     */
    public function settings(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function (): array {
            if (! Schema::hasTable('app_settings')) {
                return self::DEFAULTS;
            }

            $stored = AppSetting::query()->where('key', self::SETTING_KEY)->first()?->value;

            return array_merge(self::DEFAULTS, is_array($stored) ? $stored : []);
        });
    }

    public function allowsReimport(): bool
    {
        return (bool) ($this->settings()['allow_reimport'] ?? true);
    }

    public function updateAllowsReimport(bool $allowed): void
    {
        $settings = $this->settings();
        $settings['allow_reimport'] = $allowed;

        AppSetting::query()->updateOrCreate(
            ['key' => self::SETTING_KEY],
            ['value' => $settings],
        );

        Cache::forget(self::CACHE_KEY);
    }
}
