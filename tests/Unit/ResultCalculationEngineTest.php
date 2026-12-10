<?php

namespace Tests\Unit;

use App\Domains\Exam\Services\ExamConfigurationService;
use App\Domains\Exam\Services\MarksAndWorkflowService;
use App\Domains\Exam\Services\ResultCalculationEngine;
use App\Domains\Student\Services\StudentService;
use App\Models\AcademicSession;
use App\Models\ExamType;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\AcademicBaselineSeeder;
use Database\Seeders\ExamAndResultSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SchoolSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResultCalculationEngineTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private AcademicSession $session;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RoleAndPermissionSeeder::class,
            SchoolSettingsSeeder::class,
            AcademicBaselineSeeder::class,
            ExamAndResultSeeder::class,
        ]);

        $this->admin = User::factory()->create(['phone' => '01844000001']);
        $this->admin->assignRole('School Admin');
        $this->session = AcademicSession::query()->where('is_current', true)->firstOrFail();
    }

    public function test_scenario_g_component_pass_absent_handling_optional_bonus_and_tie_ranking(): void
    {
        $studentService = app(StudentService::class);
        $class6 = SchoolClass::query()->where('code', 'C6')->firstOrFail();
        $examType = ExamType::query()->where('code', 'ANNUAL')->firstOrFail();

        $s1 = $studentService->createStudent([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $class6->id,
            'name' => 'Rank Tie A',
            'guardian_name' => 'G1',
            'guardian_phone' => '01844000011',
            'guardian_relationship' => 'father',
        ], $this->admin);

        $s2 = $studentService->createStudent([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $class6->id,
            'name' => 'Rank Tie B',
            'guardian_name' => 'G2',
            'guardian_phone' => '01844000012',
            'guardian_relationship' => 'father',
        ], $this->admin);

        $s3 = $studentService->createStudent([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $class6->id,
            'name' => 'Component Fail Student',
            'guardian_name' => 'G3',
            'guardian_phone' => '01844000013',
            'guardian_relationship' => 'father',
        ], $this->admin);

        $s4 = $studentService->createStudent([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $class6->id,
            'name' => 'Absent Student',
            'guardian_name' => 'G4',
            'guardian_phone' => '01844000014',
            'guardian_relationship' => 'father',
        ], $this->admin);

        $config = app(ExamConfigurationService::class);
        $exam = $config->createExam([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $class6->id,
            'exam_type_id' => $examType->id,
            'name' => 'Annual Exam 2026',
            'pass_policy' => 'component_and_total',
            'optional_subject_policy' => 'bonus_above_2',
            'tie_handling' => 'competition_rank',
        ], $this->admin);

        $ban = Subject::query()->where('code', 'BAN')->firstOrFail();
        $agr = Subject::query()->where('code', 'AGR')->firstOrFail();

        // Bangla: CQ (70, pass 23) + MCQ (30, pass 10) = 100
        $esBan = $config->configureExamSubject($exam, [
            'subject_id' => $ban->id,
            'full_marks' => 100,
            'pass_marks' => 33,
            'is_optional' => false,
        ], [
            ['name' => 'CQ', 'code' => 'CQ', 'max_marks' => 70, 'pass_marks' => 23],
            ['name' => 'MCQ', 'code' => 'MCQ', 'max_marks' => 30, 'pass_marks' => 10],
        ], $this->admin);

        // Agriculture (Optional): Total 100
        $esAgr = $config->configureExamSubject($exam, [
            'subject_id' => $agr->id,
            'full_marks' => 100,
            'pass_marks' => 33,
            'is_optional' => true,
        ], [
            ['name' => 'Written', 'code' => 'WRT', 'max_marks' => 75, 'pass_marks' => 25],
            ['name' => 'Practical', 'code' => 'PRC', 'max_marks' => 25, 'pass_marks' => 8],
        ], $this->admin);

        $cq = $esBan->components->firstWhere('code', 'CQ');
        $mcq = $esBan->components->firstWhere('code', 'MCQ');
        $wrt = $esAgr->components->firstWhere('code', 'WRT');
        $prc = $esAgr->components->firstWhere('code', 'PRC');

        $marksService = app(MarksAndWorkflowService::class);
        $marksService->enterMarks($esBan, [
            // s1 & s2: exact tie (60 + 25 = 85 A+ 5.00)
            ['student_id' => $s1->id, 'component_id' => $cq->id, 'marks_obtained' => 60],
            ['student_id' => $s1->id, 'component_id' => $mcq->id, 'marks_obtained' => 25],
            ['student_id' => $s2->id, 'component_id' => $cq->id, 'marks_obtained' => 60],
            ['student_id' => $s2->id, 'component_id' => $mcq->id, 'marks_obtained' => 25],
            // s3: total 55 >= 33, BUT MCQ = 8 < 10 -> fails component_and_total!
            ['student_id' => $s3->id, 'component_id' => $cq->id, 'marks_obtained' => 47],
            ['student_id' => $s3->id, 'component_id' => $mcq->id, 'marks_obtained' => 8],
            // s4: absent
            ['student_id' => $s4->id, 'component_id' => $cq->id, 'is_absent' => true],
            ['student_id' => $s4->id, 'component_id' => $mcq->id, 'is_absent' => true],
        ], $this->admin);

        $marksService->enterMarks($esAgr, [
            ['student_id' => $s1->id, 'component_id' => $wrt->id, 'marks_obtained' => 65],
            ['student_id' => $s1->id, 'component_id' => $prc->id, 'marks_obtained' => 20],
            ['student_id' => $s2->id, 'component_id' => $wrt->id, 'marks_obtained' => 65],
            ['student_id' => $s2->id, 'component_id' => $prc->id, 'marks_obtained' => 20],
            ['student_id' => $s3->id, 'component_id' => $wrt->id, 'marks_obtained' => 50],
            ['student_id' => $s3->id, 'component_id' => $prc->id, 'marks_obtained' => 20],
            ['student_id' => $s4->id, 'component_id' => $wrt->id, 'is_absent' => true],
            ['student_id' => $s4->id, 'component_id' => $prc->id, 'is_absent' => true],
        ], $this->admin);

        $results = app(ResultCalculationEngine::class)->calculateForExam($exam, $this->admin)->keyBy('student_id');

        $r1 = $results->get($s1->id);
        $r2 = $results->get($s2->id);
        $r3 = $results->get($s3->id);
        $r4 = $results->get($s4->id);

        // Both s1 & s2 share merit position 1
        $this->assertSame(1, $r1->merit_position);
        $this->assertSame(1, $r2->merit_position);
        $this->assertSame('passed', $r1->result_status);
        $this->assertSame('5.00', $r1->gpa);

        // s3 failed due to MCQ < 10 despite total 55 >= 33
        $this->assertSame('failed', $r3->result_status);
        $this->assertNull($r3->merit_position);
        $this->assertSame('0.00', $r3->gpa);

        // s4 preserved as absent
        $this->assertSame('absent', $r4->result_status);
    }
}
