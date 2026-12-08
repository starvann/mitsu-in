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
        $this->assertNull($this->grade->average([]));
        $this->assertNull($this->grade->average([null, '']));
    }

    public function test_letter_grade_boundaries(): void
    {
        $this->assertSame('A', $this->grade->letterGrade(90.0));
        $this->assertSame('B', $this->grade->letterGrade(89.99));
        $this->assertSame('B', $this->grade->letterGrade(80.0));
        $this->assertSame('C', $this->grade->letterGrade(79.99));
        $this->assertSame('C', $this->grade->letterGrade(70.0));
        $this->assertSame('D', $this->grade->letterGrade(69.99));
        $this->assertSame('D', $this->grade->letterGrade(50.0));
        $this->assertSame('E', $this->grade->letterGrade(49.99));
        $this->assertNull($this->grade->letterGrade(null));
    }

    public function test_shiken_pass_threshold_is_75(): void
    {
        $this->assertTrue($this->grade->shikenLolos(75.0));
        $this->assertFalse($this->grade->shikenLolos(74.99));
        $this->assertFalse($this->grade->shikenLolos(null));
    }

    public function test_ujikom_competent_threshold_is_80(): void
    {
        $this->assertTrue($this->grade->ujikomKompeten(80.0));
        $this->assertFalse($this->grade->ujikomKompeten(79.99));
        $this->assertFalse($this->grade->ujikomKompeten(null));
    }
}
