<?php

namespace App\Services\Academic;

use App\Models\AppSetting;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class AttendanceSettingsService
{
    public const CACHE_KEY = 'app.attendance_settings';

    public const SETTING_KEY = 'attendance_settings';

    /**
     * @var array<string, mixed>
     */
    public const DEFAULTS = [
        'auto_alpha' => [
            'enabled' => false,
            'time' => '06:00',
            'days' => [1, 2, 3, 4, 5],
            'last_run' => null,
        ],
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

            return [
                'auto_alpha' => array_merge(
                    self::DEFAULTS['auto_alpha'],
                    is_array($stored['auto_alpha'] ?? null) ? $stored['auto_alpha'] : [],
                ),
            ];
        });
    }

    /**
     * @param  array{enabled:bool,time:string,days:array<int,int>}  $autoAlpha
     */
    public function updateAutoAlpha(array $autoAlpha): void
    {
        $settings = $this->settings();
        $settings['auto_alpha'] = array_merge($settings['auto_alpha'], [
            'enabled' => (bool) $autoAlpha['enabled'],
            'time' => $autoAlpha['time'],
            'days' => array_values(array_unique(array_map('intval', $autoAlpha['days']))),
        ]);

        AppSetting::query()->updateOrCreate(
            ['key' => self::SETTING_KEY],
            ['value' => $settings],
        );

        Cache::forget(self::CACHE_KEY);
    }

    public function markRun(CarbonInterface $date): void
    {
        $settings = $this->settings();
        $settings['auto_alpha']['last_run'] = $date->toDateString();

        AppSetting::query()->updateOrCreate(
            ['key' => self::SETTING_KEY],
            ['value' => $settings],
        );

        Cache::forget(self::CACHE_KEY);
    }

    public function autoAlphaEnabled(): bool
    {
        return (bool) ($this->settings()['auto_alpha']['enabled'] ?? false);
    }

    public function autoAlphaDueNow(CarbonInterface $now): bool
    {
        $settings = $this->settings()['auto_alpha'];

        if (! $settings['enabled']) {
            return false;
        }

        if (! in_array($now->isoWeekday(), $settings['days'], true)) {
            return false;
        }

        if ($now->format('H:i') < $settings['time']) {
            return false;
        }

        return $settings['last_run'] !== $now->toDateString();
    }
}
