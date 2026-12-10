<?php

namespace Tests\Feature\Phase5;

use App\Domains\Student\Services\StudentService;
use App\Models\AcademicSession;
use App\Models\ExamType;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use App\Models\User;
use Database\Seeders\AcademicBaselineSeeder;
use Database\Seeders\ExamAndResultSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SchoolSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ExaminationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $teacher;

    private AcademicSession $session;

    private SchoolClass $class3;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RoleAndPermissionSeeder::class,
            SchoolSettingsSeeder::class,
            AcademicBaselineSeeder::class,
            ExamAndResultSeeder::class,
        ]);

        $this->admin = User::factory()->create(['phone' => '01855000001']);
        $this->admin->assignRole('School Admin');

        $this->teacher = User::factory()->create(['phone' => '01855000002']);
        $this->teacher->assignRole('Teacher');

        $this->session = AcademicSession::query()->where('is_current', true)->firstOrFail();
        $this->class3 = SchoolClass::query()->where('code', 'C3')->firstOrFail();
    }

    public function test_marks_entry_workflow_approval_publication_and_public_result_privacy(): void
    {
        $student = app(StudentService::class)->createStudent([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class3->id,
            'name' => 'Mahir Rahman',
            'name_bn' => 'মাহির রহমান',
            'date_of_birth' => '2016-05-12',
            'address' => 'Private Rural Address',
            'guardian_name' => 'Kamrul Hasan',
            'guardian_phone' => '01855000099',
            'guardian_relationship' => 'father',
        ], $this->admin);

        $ban = Subject::query()->where('code', 'BAN')->firstOrFail();
        $examType = ExamType::query()->where('code', 'HALF_YEARLY')->firstOrFail();

        // Assign teacher only to Class 3 Bangla
        TeacherAssignment::create([
            'academic_session_id' => $this->session->id,
            'teacher_id' => $this->teacher->id,
            'school_class_id' => $this->class3->id,
            'subject_id' => $ban->id,
            'is_active' => true,
        ]);

        Sanctum::actingAs($this->admin);

        $examId = $this->postJson('/api/v1/exams', [
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class3->id,
            'exam_type_id' => $examType->id,
            'name' => 'Class 3 Half Yearly 2026',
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

        // Teacher marks validation: reject marks > 100
        Sanctum::actingAs($this->teacher);
        $this->postJson("/api/v1/exam-subjects/{$examSubjectId}/marks", [
            'entries' => [
                ['student_id' => $student->id, 'component_id' => $compId, 'marks_obtained' => 105],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('code', 'MARKS_OUT_OF_RANGE');

        // Enter valid marks & submit
        $this->postJson("/api/v1/exam-subjects/{$examSubjectId}/marks", [
            'entries' => [
                ['student_id' => $student->id, 'component_id' => $compId, 'marks_obtained' => 84],
            ],
        ])->assertOk();

        $this->postJson("/api/v1/exam-subjects/{$examSubjectId}/submit")->assertOk();

        // Admin verifies, calculates, approves
        Sanctum::actingAs($this->admin);
        $this->postJson("/api/v1/exam-subjects/{$examSubjectId}/verify")->assertOk();
        $this->postJson("/api/v1/exams/{$examId}/calculate")->assertOk();
        $this->postJson("/api/v1/exams/{$examId}/approve")->assertOk();

        // Before publishing, public lookup MUST NOT expose result
        $this->postJson('/api/v1/public/results/search', [
            'exam_id' => $examId,
            'lookup_value' => $student->student_id_code,
        ])->assertNotFound();

        // Publish result
        $this->postJson("/api/v1/exams/{$examId}/publish")->assertOk();

        // Public lookup now succeeds and exposes NO phone, DOB, or address
        $publicRes = $this->postJson('/api/v1/public/results/search', [
            'exam_id' => $examId,
            'lookup_value' => $student->student_id_code,
        ])->assertOk()
            ->assertJsonPath('data.summary.letter_grade', 'A+')
            ->assertJsonPath('data.summary.gpa', '5.00');

        $rawContent = $publicRes->getContent();
        $this->assertStringNotContainsString('01855000099', $rawContent);
        $this->assertStringNotContainsString('Private Rural Address', $rawContent);
        $this->assertStringNotContainsString('2016-05-12', $rawContent);

        // PDFs render cleanly
        $this->assertStringStartsWith('%PDF-', $this->get("/api/v1/exams/{$examId}/students/{$student->id}/marksheet/pdf")->assertOk()->getContent());
        $this->assertStringStartsWith('%PDF-', $this->get("/api/v1/exams/{$examId}/tabulation/pdf")->assertOk()->getContent());

        // Unpublish hides public result again
        $this->postJson("/api/v1/exams/{$examId}/unpublish", [
            'reason' => 'Re-checking paper',
        ])->assertOk();

        $this->postJson('/api/v1/public/results/search', [
            'exam_id' => $examId,
            'lookup_value' => $student->student_id_code,
        ])->assertNotFound();
    }
}
