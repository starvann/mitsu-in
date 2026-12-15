<?php

namespace Tests\Unit;

use App\Enums\HolidayType;
use App\Models\Holiday;
use App\Services\Academic\HolidayService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HolidayServiceTest extends TestCase
{
    use RefreshDatabase;

    private function fakeApi(array $rows): void
    {
        Http::fake([
            HolidayService::API_URL.'*' => Http::response(['success' => true, 'data' => $rows]),
        ]);
    }

    public function test_sync_stores_holidays_and_is_idempotent(): void
    {
        $this->fakeApi([
            ['date' => '2026-01-01', 'day' => 'Kamis', 'name' => 'Tahun Baru', 'type' => 'holiday'],
            ['date' => '2026-02-16', 'day' => 'Senin', 'name' => 'Imlek', 'type' => 'leave'],
        ]);

        $service = new HolidayService;
        $first = $service->sync(2026);

        $this->assertSame(['total' => 2, 'created' => 2, 'updated' => 0], $first);
        $this->assertTrue($service->isHoliday(Carbon::parse('2026-01-01')));
        $this->assertSame(HolidayType::Leave, Holiday::query()->whereDate('date', '2026-02-16')->first()->type);

        $second = $service->sync(2026);

        $this->assertSame(['total' => 2, 'created' => 0, 'updated' => 2], $second);
        $this->assertSame(2, Holiday::query()->count());
    }

    public function test_unknown_type_falls_back_to_holiday(): void
    {
        $this->fakeApi([
            ['date' => '2026-03-19', 'name' => 'Nyepi', 'type' => 'weird'],
        ]);

        (new HolidayService)->sync(2026);

        $this->assertSame(HolidayType::Holiday, Holiday::query()->first()->type);
    }

    public function test_work_days_excludes_weekends_and_holidays(): void
    {
        $service = new HolidayService;

        $this->assertSame(23, $service->workDays(Carbon::parse('2026-12-01')));

        Holiday::factory()->create(['date' => '2026-12-25']);

        $this->assertSame(22, $service->workDays(Carbon::parse('2026-12-01')));
    }

    public function test_holiday_on_weekend_does_not_reduce_work_days(): void
    {
        Holiday::factory()->create(['date' => '2026-12-26']);

        $this->assertSame(23, (new HolidayService)->workDays(Carbon::parse('2026-12-01')));
    }

    public function test_invalid_payload_throws(): void
    {
        Http::fake([
            HolidayService::API_URL.'*' => Http::response(['success' => false, 'data' => []]),
        ]);

        $this->expectException(\RuntimeException::class);

        (new HolidayService)->sync(2026);
    }
}
