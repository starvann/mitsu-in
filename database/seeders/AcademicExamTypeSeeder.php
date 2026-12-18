<?php

namespace Database\Seeders;

use App\Models\SchoolClass;
use App\Services\Academic\AssessmentConfigService;
use Illuminate\Database\Seeder;

class AcademicExamTypeSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(AssessmentConfigService::class);

        SchoolClass::query()->orderBy('id')->each(function (SchoolClass $class) use ($service): void {
            $service->ensureUjikomForClass($class);
        });
    }
}
