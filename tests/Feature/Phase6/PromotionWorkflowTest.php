<?php

namespace Tests\Feature\Phase6;

use App\Domains\Student\Services\StudentService;
use App\Models\AcademicSession;
use App\Models\AttendanceStatus;
use App\Models\Enrollment;
use App\Models\ExamType;
use App\Models\PromotionBatch;
use App\Models\PromotionRule;
use App\Models\SchoolClass;
use App\Models\StudentAttendance;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\AcademicBaselineSeeder;
use Database\Seeders\AttendanceAndRoutineSeeder;
use Database\Seeders\ExamAndResultSeeder;
use Database\Seeders\PromotionRuleSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SchoolSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PromotionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $teacher;

    private AcademicSession $session2026;

    private AcademicSession $session2027;

    private SchoolClass $class3;

    private SchoolClass $class4;

    private SchoolClass $class10;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RoleAndPermissionSeeder::class,
            SchoolSettingsSeeder::class,
            AcademicBaselineSeeder::class,
            AttendanceAndRoutineSeeder::class,
            ExamAndResultSeeder::class,
            PromotionRuleSeeder::class,
        ]);

        $this->admin = User::factory()->create(['phone' => '01866000001']);
        $this->admin->assignRole('School Admin');

        $this->teacher = User::factory()->create(['phone' => '01866000002']);
        $this->teacher->assignRole('Teacher');

        $this->session2026 = AcademicSession::query()->where('is_current', true)->firstOrFail();
        $this->session2027 = AcademicSession::create([
            'name' => '2027',
            'name_bn' => '২০২৭',
            'start_date' => '2027-01-01',
            'end_date' => '2027-12-31',
            'is_current' => false,
            'status' => 'active',
        ]);

        $this->class3 = SchoolClass::query()->where('code', 'C3')->firstOrFail();
        $this->class4 = SchoolClass::query()->where('code', 'C4')->firstOrFail();
        $this->class10 = SchoolClass::query()->where('code', 'C10')->firstOrFail();
    }

    public function test_promotion_requires_approved_final_exam_evaluates_eligibility_and_preserves_history(): void
    {
        $studentService = app(StudentService::class);
        $s1 = $studentService->createStudent([
            'academic_session_id' => $this->session2026->id,
            'school_class_id' => $this->class3->id,
            'name' => 'Roll One',
            'guardian_name' => 'Parent 1',
            'guardian_phone' => '01866000011',
        ], $this->admin);
        $s2 = $studentService->createStudent([
            'academic_session_id' => $this->session2026->id,
            'school_class_id' => $this->class3->id,
            'name' => 'Roll Two Topper',
            'guardian_name' => 'Parent 2',
            'guardian_phone' => '01866000012',
        ], $this->admin);
        $s3 = $studentService->createStudent([
            'academic_session_id' => $this->session2026->id,
            'school_class_id' => $this->class3->id,
            'name' => 'Roll Three Failed',
            'guardian_name' => 'Parent 3',
            'guardian_phone' => '01866000013',
        ], $this->admin);

        // Historical attendance row that must remain preserved after promotion
        $presentStatus = AttendanceStatus::query()->where('counts_as_present', true)->firstOrFail();
        $s1EnrollmentId = $s1->enrollments()->where('status', 'active')->value('id');
        StudentAttendance::create([
            'enrollment_id' => $s1EnrollmentId,
            'student_id' => $s1->id,
            'academic_session_id' => $this->session2026->id,
            'school_class_id' => $this->class3->id,
            'attendance_date' => '2026-03-10',
            'attendance_status_id' => $presentStatus->id,
            'status_code' => $presentStatus->code,
            'marked_by' => $this->admin->id,
        ]);

        $ban = Subject::query()->where('code', 'BAN')->firstOrFail();
        $finalExamType = ExamType::query()->where('is_final_exam', true)->firstOrFail();

        Sanctum::actingAs($this->admin);

        // Configure dedicated rule without conditional promotion so failed student repeats
        $ruleId = $this->postJson('/api/v1/promotions/rules', [
            'name' => 'Class 3 Strict Promotion',
            'source_class_id' => $this->class3->id,
            'destination_class_id' => $this->class4->id,
            'minimum_gpa' => 1.00,
            'minimum_percentage' => 33,
            'max_failed_subjects' => 0,
            'require_all_compulsory_pass' => true,
            'allow_conditional_promotion' => false,
            'repeat_on_fail' => true,
            'require_approved_final_result' => true,
            'roll_generation_policy' => 'merit_order',
        ])->assertCreated()->json('data.id');

        $examId = $this->postJson('/api/v1/exams', [
            'academic_session_id' => $this->session2026->id,
            'school_class_id' => $this->class3->id,
            'exam_type_id' => $finalExamType->id,
            'name' => 'Annual Exam 2026 Class 3',
        ])->assertCreated()->json('data.id');

        $esRes = $this->postJson("/api/v1/exams/{$examId}/subjects", [
            'subject_id' => $ban->id,
            'full_marks' => 100,
            'pass_marks' => 33,
            'components' => [
                ['name' => 'Total', 'code' => 'TOTAL', 'max_marks' => 100, 'pass_marks' => 33],
            ],
        ])->assertCreated();

        $examSubjectId = $esRes->json('data.id');
        $compId = $esRes->json('data.components.0.id');

        $this->postJson("/api/v1/exam-subjects/{$examSubjectId}/marks", [
            'entries' => [
                ['student_id' => $s1->id, 'component_id' => $compId, 'marks_obtained' => 82],
                ['student_id' => $s2->id, 'component_id' => $compId, 'marks_obtained' => 94],
                ['student_id' => $s3->id, 'component_id' => $compId, 'marks_obtained' => 20],
            ],
        ])->assertOk();
        $this->postJson("/api/v1/exam-subjects/{$examSubjectId}/submit")->assertOk();
        $this->postJson("/api/v1/exam-subjects/{$examSubjectId}/verify")->assertOk();
        $this->postJson("/api/v1/exams/{$examId}/calculate")->assertOk();

        // Must block promotion preview while exam is calculated but NOT approved
        $this->postJson('/api/v1/promotions/preview', [
            'promotion_rule_id' => $ruleId,
            'source_session_id' => $this->session2026->id,
            'destination_session_id' => $this->session2027->id,
            'exam_id' => $examId,
        ])->assertStatus(422)
            ->assertJsonPath('code', 'FINAL_EXAM_NOT_APPROVED');

        // Approve final exam
        $this->postJson("/api/v1/exams/{$examId}/approve")->assertOk();

        // Preview shows s1 & s2 eligible, s3 repeated
        $previewRes = $this->postJson('/api/v1/promotions/preview', [
            'promotion_rule_id' => $ruleId,
            'source_session_id' => $this->session2026->id,
            'destination_session_id' => $this->session2027->id,
            'exam_id' => $examId,
        ])->assertOk();

        $items = collect($previewRes->json('data.items'))->keyBy('student_id');
        $this->assertTrue($items[$s1->id]['eligible']);
        $this->assertSame('promoted', $items[$s1->id]['recommended_decision']);
        $this->assertTrue($items[$s2->id]['eligible']);
        $this->assertFalse($items[$s3->id]['eligible']);
        $this->assertSame('repeated', $items[$s3->id]['recommended_decision']);

        // Execute promotion
        $execRes = $this->postJson('/api/v1/promotions/execute', [
            'promotion_rule_id' => $ruleId,
            'source_session_id' => $this->session2026->id,
            'destination_session_id' => $this->session2027->id,
            'exam_id' => $examId,
            'notes' => 'Year-end promotion 2026 -> 2027',
        ])->assertCreated();

        $batchId = $execRes->json('data.id');
        $this->assertDatabaseHas('promotion_batches', ['id' => $batchId, 'executed_by' => $this->admin->id]);

        // Historical Student ID and Admission Roll remain unchanged
        $s2Fresh = $s2->fresh();
        $this->assertSame($s2->student_id_code, $s2Fresh->student_id_code);
        $this->assertSame($s2->admission_roll, $s2Fresh->admission_roll);

        // Merit rank 1 (s2) gets Roll 1 in Class 4 (2027); Merit rank 2 (s1) gets Roll 2 in Class 4 (2027)
        $s2NewEnrollment = Enrollment::query()->where('student_id', $s2->id)->where('academic_session_id', $this->session2027->id)->firstOrFail();
        $s1NewEnrollment = Enrollment::query()->where('student_id', $s1->id)->where('academic_session_id', $this->session2027->id)->firstOrFail();
        $this->assertSame($this->class4->id, $s2NewEnrollment->school_class_id);
        $this->assertSame(1, $s2NewEnrollment->class_roll);
        $this->assertSame(2, $s1NewEnrollment->class_roll);
        $this->assertSame('active', $s1NewEnrollment->status);

        // Failed student (s3) repeats Class 3 in 2027
        $s3NewEnrollment = Enrollment::query()->where('student_id', $s3->id)->where('academic_session_id', $this->session2027->id)->firstOrFail();
        $this->assertSame($this->class3->id, $s3NewEnrollment->school_class_id);
        $this->assertSame('active', $s3NewEnrollment->status);

        // Historical 2026 enrollments & attendance & exam results remain preserved
        $this->assertDatabaseHas('enrollments', ['id' => $s1EnrollmentId, 'status' => 'promoted']);
        $this->assertDatabaseHas('student_attendances', ['enrollment_id' => $s1EnrollmentId]);
        $this->assertDatabaseHas('exam_student_results', ['exam_id' => $examId, 'student_id' => $s2->id]);

        // History listing includes the batch
        $this->getJson('/api/v1/promotions/history')
            ->assertOk()
            ->assertJsonPath('data.data.0.id', $batchId);
    }

    public function test_graduation_rule_and_permission_protected_manual_exception_with_required_reason(): void
    {
        $studentService = app(StudentService::class);
        $c10Student = $studentService->createStudent([
            'academic_session_id' => $this->session2026->id,
            'school_class_id' => $this->class10->id,
            'name' => 'SSC Candidate',
            'guardian_name' => 'Parent 10',
            'guardian_phone' => '01866000021',
        ], $this->admin);

        $c3Student = $studentService->createStudent([
            'academic_session_id' => $this->session2026->id,
            'school_class_id' => $this->class3->id,
            'name' => 'Medical Absence Override',
            'guardian_name' => 'Parent 3',
            'guardian_phone' => '01866000022',
        ], $this->admin);

        // Teacher lacks promotion permissions
        $c3Rule = PromotionRule::query()
            ->where('source_class_id', $this->class3->id)
            ->where('destination_class_id', $this->class4->id)
            ->firstOrFail();

        Sanctum::actingAs($this->teacher);
        $this->postJson('/api/v1/promotions/execute', [
            'promotion_rule_id' => $c3Rule->id,
            'source_session_id' => $this->session2026->id,
            'destination_session_id' => $this->session2027->id,
        ])->assertForbidden();

        // Admin approves final exams for Class 10 & Class 3
        $ban = Subject::query()->where('code', 'BAN')->firstOrFail();
        $finalExamType = ExamType::query()->where('is_final_exam', true)->firstOrFail();
        Sanctum::actingAs($this->admin);

        // Class 3 exam where c3Student fails (or manual exception)
        $c3ExamId = $this->postJson('/api/v1/exams', [
            'academic_session_id' => $this->session2026->id,
            'school_class_id' => $this->class3->id,
            'exam_type_id' => $finalExamType->id,
            'name' => 'Annual Class 3',
        ])->assertCreated()->json('data.id');
        $es3 = $this->postJson("/api/v1/exams/{$c3ExamId}/subjects", [
            'subject_id' => $ban->id,
            'full_marks' => 100,
            'pass_marks' => 33,
            'components' => [['name' => 'Total', 'code' => 'TOTAL', 'max_marks' => 100, 'pass_marks' => 33]],
        ])->assertCreated();
        $this->postJson("/api/v1/exam-subjects/{$es3->json('data.id')}/marks", [
            'entries' => [['student_id' => $c3Student->id, 'component_id' => $es3->json('data.components.0.id'), 'is_absent' => true]],
        ])->assertOk();
        $this->postJson("/api/v1/exam-subjects/{$es3->json('data.id')}/submit")->assertOk();
        $this->postJson("/api/v1/exam-subjects/{$es3->json('data.id')}/verify")->assertOk();
        $this->postJson("/api/v1/exams/{$c3ExamId}/calculate")->assertOk();
        $this->postJson("/api/v1/exams/{$c3ExamId}/approve")->assertOk();

        // Manual override without reason must be rejected
        $this->postJson('/api/v1/promotions/execute', [
            'promotion_rule_id' => $c3Rule->id,
            'source_session_id' => $this->session2026->id,
            'destination_session_id' => $this->session2027->id,
            'exam_id' => $c3ExamId,
            'overrides' => [
                ['student_id' => $c3Student->id, 'decision' => 'manual_exception', 'reason' => ''],
            ],
        ])->assertUnprocessable();

        // Manual override WITH reason succeeds and records audit trail
        $this->postJson('/api/v1/promotions/execute', [
            'promotion_rule_id' => $c3Rule->id,
            'source_session_id' => $this->session2026->id,
            'destination_session_id' => $this->session2027->id,
            'exam_id' => $c3ExamId,
            'overrides' => [
                ['student_id' => $c3Student->id, 'decision' => 'manual_exception', 'reason' => 'Approved by Principal after medical board review'],
            ],
        ])->assertCreated();

        $this->assertDatabaseHas('promotion_records', [
            'student_id' => $c3Student->id,
            'decision' => 'manual_exception',
            'is_manual_override' => true,
            'override_reason' => 'Approved by Principal after medical board review',
        ]);
        $this->assertDatabaseHas('enrollments', [
            'student_id' => $c3Student->id,
            'academic_session_id' => $this->session2027->id,
            'school_class_id' => $this->class4->id,
        ]);

        // Class 10 Graduation Rule
        $c10ExamId = $this->postJson('/api/v1/exams', [
            'academic_session_id' => $this->session2026->id,
            'school_class_id' => $this->class10->id,
            'exam_type_id' => $finalExamType->id,
            'name' => 'Annual Class 10 Test',
        ])->assertCreated()->json('data.id');
        $es10 = $this->postJson("/api/v1/exams/{$c10ExamId}/subjects", [
            'subject_id' => $ban->id,
            'full_marks' => 100,
            'pass_marks' => 33,
            'components' => [['name' => 'Total', 'code' => 'TOTAL', 'max_marks' => 100, 'pass_marks' => 33]],
        ])->assertCreated();
        $this->postJson("/api/v1/exam-subjects/{$es10->json('data.id')}/marks", [
            'entries' => [
                ['student_id' => $c10Student->id, 'component_id' => $es10->json('data.components.0.id'), 'marks_obtained' => 85],
            ],
        ])->assertOk();
        $this->postJson("/api/v1/exam-subjects/{$es10->json('data.id')}/submit")->assertOk();
        $this->postJson("/api/v1/exam-subjects/{$es10->json('data.id')}/verify")->assertOk();
        $this->postJson("/api/v1/exams/{$c10ExamId}/calculate")->assertOk();
        $this->postJson("/api/v1/exams/{$c10ExamId}/approve")->assertOk();

        $gradRule = PromotionRule::query()
            ->where('source_class_id', $this->class10->id)
            ->where('is_graduation', true)
            ->firstOrFail();

        $batchCountBefore = PromotionBatch::count();
        $this->postJson('/api/v1/promotions/execute', [
            'promotion_rule_id' => $gradRule->id,
            'source_session_id' => $this->session2026->id,
            'exam_id' => $c10ExamId,
        ])->assertCreated();

        $this->assertSame($batchCountBefore + 1, PromotionBatch::count());
        $this->assertDatabaseHas('students', ['id' => $c10Student->id, 'status' => 'graduated']);
        $this->assertDatabaseHas('student_status_histories', ['student_id' => $c10Student->id, 'to_status' => 'graduated']);
    }
}
