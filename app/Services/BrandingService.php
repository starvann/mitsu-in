<?php

namespace App\Services;

use App\Models\AppSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class BrandingService
{
    public const CACHE_KEY = 'app.branding';

    public const SETTING_KEY = 'branding';

    /**
     * @var array<string, string|null>
     */
    public const DEFAULTS = [
        'app_name' => 'Mitsu-in',
        'app_subname' => 'LPK Mitsu Gakuen Banyuputih',
        'logo_path' => null,
    ];

    /**
     * @return array<string, string|null>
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

    /**
     * @return array<string, string|null>
     */
    public function shared(): array
    {
        $settings = $this->settings();
        $settings['logo_url'] = $settings['logo_path']
            ? Storage::disk('public')->url($settings['logo_path'])
            : null;

        return $settings;
    }

    /**
     * @param  array<string, string|null>  $data
     */
    public function update(array $data): void
    {
        $current = $this->settings();

        $value = array_merge($current, [
            'app_name' => trim((string) ($data['app_name'] ?? $current['app_name'])),
            'app_subname' => trim((string) ($data['app_subname'] ?? $current['app_subname'])),
            'logo_path' => $data['logo_path'] ?? $current['logo_path'],
        ]);

        AppSetting::query()->updateOrCreate(
            ['key' => self::SETTING_KEY],
            ['value' => $value],
        );

        Cache::forget(self::CACHE_KEY);
    }

    public function reset(): void
    {
        $this->deleteLogo($this->settings()['logo_path']);

        AppSetting::query()->where('key', self::SETTING_KEY)->delete();

        Cache::forget(self::CACHE_KEY);
    }

    public function deleteLogo(?string $path): void
    {
        if ($path && str_starts_with($path, 'branding/')) {
            Storage::disk('public')->delete($path);
        }
    }
}
