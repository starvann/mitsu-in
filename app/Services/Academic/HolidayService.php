<?php

namespace App\Services\Academic;

use App\Enums\HolidayType;
use App\Models\Holiday;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class HolidayService
{
    public const API_URL = 'https://tanggalmerah.upset.dev/api/holidays';

    /**
     * Ambil hari libur satu tahun dari API dan simpan ke DB.
     *
     * @return array{total:int,created:int,updated:int}
     */
    public function sync(int $year): array
    {
        $payload = Http::timeout(10)
            ->retry(2, 500)
            ->get(self::API_URL, ['year' => $year])
            ->throw()
            ->json();

        if (($payload['success'] ?? false) !== true || ! is_array($payload['data'] ?? null)) {
            throw new RuntimeException('Bentuk respons hari libur tidak dikenali.');
        }

        $created = 0;
        $updated = 0;
        $now = now();

        foreach ($payload['data'] as $row) {
            if (! is_array($row) || empty($row['date'])) {
                continue;
            }

            try {
                $date = Carbon::parse($row['date'])->toDateString();
            } catch (\Throwable) {
                continue;
            }

            $type = HolidayType::tryFrom((string) ($row['type'] ?? '')) ?? HolidayType::Holiday;
            $holiday = Holiday::query()->updateOrCreate(
                ['date' => $date],
                [
                    'name' => mb_substr((string) ($row['name'] ?? 'Hari Libur'), 0, 160),
                    'type' => $type,
                    'source' => 'tanggalmerah.upset.dev',
                    'fetched_at' => $now,
                ],
            );

            $holiday->wasRecentlyCreated ? $created++ : $updated++;
        }

        return ['total' => $created + $updated, 'created' => $created, 'updated' => $updated];
    }

    public function isHoliday(CarbonInterface $date): bool
    {
        return Holiday::query()->whereDate('date', $date->toDateString())->exists();
    }

    /**
     * @return array<string, string> tanggal (Y-m-d) => nama libur
     */
    public function holidayDates(CarbonInterface $from, CarbonInterface $to): array
    {
        return Holiday::query()
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('date')
            ->pluck('name', 'date')
            ->mapWithKeys(fn (string $name, string $date): array => [Carbon::parse($date)->toDateString() => $name])
            ->all();
    }

    public function workDays(CarbonInterface $month): int
    {
        $start = Carbon::parse($month)->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $holidays = $this->holidayDates($start, $end);

        $days = 0;
        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            if ($date->isWeekend() || isset($holidays[$date->toDateString()])) {
                continue;
            }
            $days++;
        }

        return $days;
    }

    /**
     * @return Collection<int, Holiday>
     */
    public function forYear(int $year): Collection
    {
        return Holiday::query()
            ->whereYear('date', $year)
            ->orderBy('date')
            ->get();
    }

    public function lastFetchedAt(): ?CarbonInterface
    {
        $value = Holiday::query()->max('fetched_at');

        return $value ? Carbon::parse($value) : null;
    }

    public function logFailure(int $year, \Throwable $exception): void
    {
        Log::warning('sync-holidays gagal', [
            'year' => $year,
            'message' => $exception->getMessage(),
        ]);
    }
}
