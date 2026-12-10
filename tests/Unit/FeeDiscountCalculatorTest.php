<?php

namespace Tests\Unit;

use App\Domains\Fee\Services\FeeConfigurationService;
use App\Domains\Fee\Services\FeeDiscountCalculator;
use App\Domains\Student\Services\StudentService;
use App\Models\AcademicSession;
use App\Models\FeeScheme;
use App\Models\FeeType;
use App\Models\SchoolClass;
use App\Models\User;
use Database\Seeders\AcademicBaselineSeeder;
use Database\Seeders\FeeAndAccountingSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SchoolSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeeDiscountCalculatorTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private AcademicSession $session;

    private SchoolClass $class6;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RoleAndPermissionSeeder::class,
            SchoolSettingsSeeder::class,
            AcademicBaselineSeeder::class,
            FeeAndAccountingSeeder::class,
        ]);

        $this->admin = User::factory()->create(['phone' => '01811000001']);
        $this->admin->assignRole('School Admin');
        $this->session = AcademicSession::query()->where('is_current', true)->firstOrFail();
        $this->class6 = SchoolClass::query()->where('code', 'C6')->firstOrFail();
    }

    public function test_scenario_c_staff_student_25_percent_discount(): void
    {
        $student = app(StudentService::class)->createStudent([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class6->id,
            'name' => 'Staff Child',
            'guardian_name' => 'Staff Parent',
            'guardian_phone' => '01811000010',
            'guardian_relationship' => 'father',
        ], $this->admin);

        $staffScheme = FeeScheme::query()->where('code', 'STAFF25')->firstOrFail();
        app(FeeConfigurationService::class)->assignSchemeToStudent($student, $staffScheme, [
            'start_date' => '2026-01-01',
        ], $this->admin);

        $tuition = FeeType::query()->where('code', 'TUITION')->firstOrFail();
        $picnic = FeeType::query()->where('code', 'PICNIC')->firstOrFail();

        $calculator = app(FeeDiscountCalculator::class);

        $tuitionCalc = $calculator->calculateForItem($student, $tuition, '500.00', '2026-02-01', $this->session->id, $this->class6->id);
        $this->assertSame('125.00', $tuitionCalc['discount_amount']);
        $this->assertSame('375.00', $tuitionCalc['payable_amount']);

        $picnicCalc = $calculator->calculateForItem($student, $picnic, '400.00', '2026-02-01', $this->session->id, $this->class6->id);
        $this->assertSame('0.00', $picnicCalc['discount_amount']);
        $this->assertSame('400.00', $picnicCalc['payable_amount']);
    }

    public function test_scenario_d_partial_concession_waives_tuition_only(): void
    {
        $student = app(StudentService::class)->createStudent([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class6->id,
            'name' => 'Partial Waiver Student',
            'guardian_name' => 'Parent Partial',
            'guardian_phone' => '01811000011',
            'guardian_relationship' => 'mother',
        ], $this->admin);

        $scheme = FeeScheme::query()->where('code', 'PARTIAL_TUITION')->firstOrFail();
        app(FeeConfigurationService::class)->assignSchemeToStudent($student, $scheme, [
            'start_date' => '2026-01-01',
        ], $this->admin);

        $tuition = FeeType::query()->where('code', 'TUITION')->firstOrFail();
        $classTest = FeeType::query()->where('code', 'CLASS_TEST')->firstOrFail();
        $picnic = FeeType::query()->where('code', 'PICNIC')->firstOrFail();

        $calculator = app(FeeDiscountCalculator::class);

        $this->assertSame('0.00', $calculator->calculateForItem($student, $tuition, '500.00', '2026-02-01')['payable_amount']);
        $this->assertSame('100.00', $calculator->calculateForItem($student, $classTest, '100.00', '2026-02-01')['payable_amount']);
        $this->assertSame('400.00', $calculator->calculateForItem($student, $picnic, '400.00', '2026-02-01')['payable_amount']);
    }

    public function test_scenario_e_full_waiver_and_non_overlapping_priority_rule(): void
    {
        $student = app(StudentService::class)->createStudent([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class6->id,
            'name' => 'Full Waiver Student',
            'guardian_name' => 'Parent Full',
            'guardian_phone' => '01811000012',
            'guardian_relationship' => 'father',
        ], $this->admin);

        $fullWaiver = FeeScheme::query()->where('code', 'FULL_WAIVER')->firstOrFail();
        $staffScheme = FeeScheme::query()->where('code', 'STAFF25')->firstOrFail();

        $configService = app(FeeConfigurationService::class);
        $configService->assignSchemeToStudent($student, $fullWaiver, ['start_date' => '2026-01-01'], $this->admin);
        $configService->assignSchemeToStudent($student, $staffScheme, ['start_date' => '2026-01-01'], $this->admin);

        $tuition = FeeType::query()->where('code', 'TUITION')->firstOrFail();
        $certificate = FeeType::query()->where('code', 'CERTIFICATE')->firstOrFail(); // is_discount_eligible = false

        $calculator = app(FeeDiscountCalculator::class);

        $tuitionCalc = $calculator->calculateForItem($student, $tuition, '500.00', '2026-02-01');
        $this->assertSame('500.00', $tuitionCalc['discount_amount']);
        $this->assertSame('0.00', $tuitionCalc['payable_amount']);
        $this->assertCount(1, $tuitionCalc['snapshot']['applied_rules']);

        // Ineligible fee remains payable
        $certCalc = $calculator->calculateForItem($student, $certificate, '200.00', '2026-02-01');
        $this->assertSame('0.00', $certCalc['discount_amount']);
        $this->assertSame('200.00', $certCalc['payable_amount']);
    }
}
