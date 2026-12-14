<?php

namespace Database\Seeders;

use App\Models\AssessmentPeriod;
use Illuminate\Database\Seeder;

class AssessmentPeriodSeeder extends Seeder
{
    public function run(): void
    {
        AssessmentPeriod::updateOrCreate(
            ['label' => 'Semester 1 2026'],
            ['urutan' => 1, 'status' => 'berjalan']
        );
    }
}
