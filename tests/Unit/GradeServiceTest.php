<?php

namespace Tests\Unit;

use App\Services\Academic\GradeService;
use PHPUnit\Framework\TestCase;

class GradeServiceTest extends TestCase
{
    private GradeService $grade;

    protected function setUp(): void
    {
        parent::setUp();

        $this->grade = new GradeService;
    }

    public function test_average_ignores_empty_values(): void
    {
        $this->assertSame(90.0, $this->grade->average([80, 100]));
        $this->assertSame(80.0, $this->grade->average([80, null, '']));
        $this->assertSame(85.0, $this->grade->average(['85.5', '84.5']));
        $this->assertSame(83.33, $this->grade->average([80, 85, 85]));
        $this->assertNull($this->grade->average([]));
        $this->assertNull($this->grade->average([null, '']));
    }
}
