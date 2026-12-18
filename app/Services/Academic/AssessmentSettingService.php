<?php

namespace App\Services\Academic;

use App\Enums\AssessmentCategory;
use App\Models\AppSetting;
use Illuminate\Support\Facades\Schema;

class AssessmentSettingService
{
    public const SETTING_KEY = 'penilaian';

    /**
     * @var array<string, mixed>
     */
    public const DEFAULTS = [
        'nilai_maks' => [
            'shiken' => null,
            'ujikom' => null,
            'kotoba' => null,
            'kanji' => null,
        ],
        'ambang_lulus' => [
            'shiken' => null,
            'ujikom' => null,
            'kotoba' => null,
            'kanji' => null,
        ],
        'rumus' => null,
    ];

    /**
     * @return array<string, mixed>
     */
    public function settings(): array
    {
        $defaults = self::DEFAULTS;

        if (! Schema::hasTable('app_settings')) {
            return $defaults;
        }

        $stored = AppSetting::query()->where('key', self::SETTING_KEY)->first()?->value;

        if (! is_array($stored)) {
            return $defaults;
        }

        foreach (['nilai_maks', 'ambang_lulus'] as $group) {
            $defaults[$group] = array_merge(
                $defaults[$group],
                is_array($stored[$group] ?? null) ? $stored[$group] : []
            );
        }

        $defaults['rumus'] = $stored['rumus'] ?? null;

        return $defaults;
    }

    public function maxFor(AssessmentCategory|string $category): ?float
    {
        $key = $category instanceof AssessmentCategory ? $category->value : $category;
        $value = $this->settings()['nilai_maks'][$key] ?? null;

        return $value === null || $value === '' ? null : (float) $value;
    }

    public function thresholdFor(AssessmentCategory|string $category): ?float
    {
        $key = $category instanceof AssessmentCategory ? $category->value : $category;
        $value = $this->settings()['ambang_lulus'][$key] ?? null;

        return $value === null || $value === '' ? null : (float) $value;
    }

    /**
     * @param  array<string, mixed>  $nilaiMaks
     * @param  array<string, mixed>  $ambangLulus
     */
    public function update(array $nilaiMaks, array $ambangLulus, ?string $rumus = null): void
    {
        $cleanNumber = function ($value): ?float {
            if ($value === null || $value === '') {
                return null;
            }

            return round((float) $value, 2);
        };

        $payload = self::DEFAULTS;
        foreach (AssessmentCategory::cases() as $category) {
            $payload['nilai_maks'][$category->value] = $cleanNumber($nilaiMaks[$category->value] ?? null);
            $payload['ambang_lulus'][$category->value] = $cleanNumber($ambangLulus[$category->value] ?? null);
        }
        $payload['rumus'] = $rumus === null || trim($rumus) === '' ? null : trim($rumus);

        AppSetting::query()->updateOrCreate(
            ['key' => self::SETTING_KEY],
            ['value' => $payload],
        );
    }
}
