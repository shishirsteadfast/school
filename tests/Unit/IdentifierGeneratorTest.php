<?php

namespace Tests\Unit;

use App\Domains\Admission\Services\IdentifierGeneratorService;
use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use Database\Seeders\AcademicBaselineSeeder;
use Database\Seeders\SchoolSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IdentifierGeneratorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([SchoolSettingsSeeder::class, AcademicBaselineSeeder::class]);
    }

    public function test_it_generates_unique_sequential_student_ids_and_admission_rolls(): void
    {
        $session = AcademicSession::query()->where('is_current', true)->firstOrFail();
        $generator = app(IdentifierGeneratorService::class);

        $id1 = $generator->generateStudentId($session);
        $id2 = $generator->generateStudentId($session);

        $this->assertSame('BMS-2026-0001', $id1);
        $this->assertSame('BMS-2026-0002', $id2);

        $roll1 = $generator->generateAdmissionRoll($session);
        $roll2 = $generator->generateAdmissionRoll($session);

        $this->assertSame('ADM-2026-0001', $roll1);
        $this->assertSame('ADM-2026-0002', $roll2);
    }

    public function test_class_roll_generation_starts_at_one_per_class_section_scope(): void
    {
        $session = AcademicSession::query()->where('is_current', true)->firstOrFail();
        $class1 = SchoolClass::query()->where('code', 'C1')->firstOrFail();
        $secA = Section::query()->where('school_class_id', $class1->id)->where('code', 'A')->firstOrFail();

        $generator = app(IdentifierGeneratorService::class);

        $this->assertSame(1, $generator->nextClassRoll($session->id, $class1->id, $secA->id));
    }
}
