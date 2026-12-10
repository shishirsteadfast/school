<?php

namespace Tests\Feature\Phase8;

use App\Domains\Student\Services\StudentService;
use App\Models\AcademicSession;
use App\Models\Book;
use App\Models\CertificateTemplate;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use App\Models\User;
use Database\Seeders\AcademicBaselineSeeder;
use Database\Seeders\AdditionalModulesSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SchoolSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class HomeworkLibraryCertificateReportsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $teacher;

    private AcademicSession $session;

    private SchoolClass $class3;

    private SchoolClass $class4;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RoleAndPermissionSeeder::class,
            SchoolSettingsSeeder::class,
            AcademicBaselineSeeder::class,
            AdditionalModulesSeeder::class,
        ]);

        $this->admin = User::factory()->create(['phone' => '01888000001']);
        $this->admin->assignRole('School Admin');

        $this->teacher = User::factory()->create(['phone' => '01888000002']);
        $this->teacher->assignRole('Teacher');

        $this->session = AcademicSession::query()->where('is_current', true)->firstOrFail();
        $this->class3 = SchoolClass::query()->where('code', 'C3')->firstOrFail();
        $this->class4 = SchoolClass::query()->where('code', 'C4')->firstOrFail();
    }

    public function test_homework_teacher_scoping_completion_tracking_and_student_view_only(): void
    {
        $ban = Subject::query()->where('code', 'BAN')->firstOrFail();
        TeacherAssignment::create([
            'academic_session_id' => $this->session->id,
            'teacher_id' => $this->teacher->id,
            'school_class_id' => $this->class3->id,
            'subject_id' => $ban->id,
            'is_active' => true,
        ]);

        $student = app(StudentService::class)->createStudent([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class3->id,
            'name' => 'HW Student',
            'guardian_name' => 'HW Parent',
            'guardian_phone' => '01888000011',
        ], $this->admin);
        $studentUser = User::factory()->create(['phone' => '01888000012']);
        $studentUser->assignRole('Student');
        $student->update(['user_id' => $studentUser->id]);

        Sanctum::actingAs($this->teacher);

        // Unassigned Class 4 fails with 403
        $this->postJson('/api/v1/homework', [
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class4->id,
            'subject_id' => $ban->id,
            'title' => 'Unauthorized Class 4 HW',
            'description' => 'Should fail',
            'assigned_date' => '2026-04-01',
            'due_date' => '2026-04-03',
        ])->assertForbidden();

        // Assigned Class 3 succeeds
        $hwId = $this->postJson('/api/v1/homework', [
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class3->id,
            'subject_id' => $ban->id,
            'title' => 'Write Paragraph on School',
            'title_bn' => 'বিদ্যালয় সম্পর্কে অনুচ্ছেদ',
            'description' => 'Write 10 lines cleanly in notebook.',
            'assigned_date' => '2026-04-01',
            'due_date' => '2026-04-05',
        ])->assertCreated()->json('data.id');

        // Teacher tracks completion & feedback
        $this->postJson("/api/v1/homework/{$hwId}/completions", [
            'entries' => [
                ['student_id' => $student->id, 'status' => 'completed', 'teacher_feedback' => 'Neat handwriting'],
            ],
        ])->assertOk();

        // Student views homework + teacher feedback (cannot create homework -> 403)
        Sanctum::actingAs($studentUser);
        $this->getJson('/api/v1/homework')
            ->assertOk()
            ->assertJsonPath('data.data.0.completions.0.status', 'completed')
            ->assertJsonPath('data.data.0.completions.0.teacher_feedback', 'Neat handwriting');

        $this->postJson('/api/v1/homework', ['title' => 'Forbidden'])
            ->assertForbidden();
    }

    public function test_library_inventory_issue_return_and_stock_guard(): void
    {
        $student = app(StudentService::class)->createStudent([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class3->id,
            'name' => 'Library Reader',
            'guardian_name' => 'G1',
            'guardian_phone' => '01888000021',
        ], $this->admin);

        Sanctum::actingAs($this->admin);

        $bookId = $this->postJson('/api/v1/library/books', [
            'title' => 'Single Copy Book',
            'author' => 'Author X',
            'isbn_or_code' => 'LIB-SINGLE-1',
            'total_copies' => 1,
        ])->assertCreated()->json('data.id');

        $issueId = $this->postJson('/api/v1/library/issues', [
            'book_id' => $bookId,
            'borrower_type' => 'student',
            'borrower_student_id' => $student->id,
            'issue_date' => '2026-04-01',
            'due_date' => '2026-04-05',
        ])->assertCreated()->json('data.id');

        $this->assertSame(0, Book::findOrFail($bookId)->available_copies);

        // Issuing when 0 copies remain fails cleanly
        $this->postJson('/api/v1/library/issues', [
            'book_id' => $bookId,
            'borrower_type' => 'staff',
            'borrower_user_id' => $this->teacher->id,
            'issue_date' => '2026-04-02',
            'due_date' => '2026-04-06',
        ])->assertStatus(422)->assertJsonPath('code', 'BOOK_OUT_OF_STOCK');

        // Returning restores available copy & accepts fine
        $this->postJson("/api/v1/library/issues/{$issueId}/return", [
            'return_date' => '2026-04-08',
            'fine_amount' => 15.00,
        ])->assertOk()->assertJsonPath('data.status', 'returned');

        $this->assertSame(1, Book::findOrFail($bookId)->available_copies);
    }

    public function test_certificate_merge_pdf_cancellation_and_general_reports_csv_export(): void
    {
        $student = app(StudentService::class)->createStudent([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class3->id,
            'name' => 'Tanvir Ahmed',
            'name_bn' => 'তানভীর আহমেদ',
            'father_name' => 'Mizanur Rahman',
            'mother_name' => 'Salma Begum',
            'guardian_name' => 'Mizanur Rahman',
            'guardian_phone' => '01888000031',
        ], $this->admin);

        Sanctum::actingAs($this->admin);
        $tcTemplate = CertificateTemplate::query()->where('code', 'TC')->firstOrFail();

        $issueRes = $this->postJson('/api/v1/certificates/issue', [
            'certificate_template_id' => $tcTemplate->id,
            'student_id' => $student->id,
            'academic_session_id' => $this->session->id,
            'issue_date' => '2026-04-10',
        ])->assertCreated();

        $certId = $issueRes->json('data.id');
        $certNo = $issueRes->json('data.certificate_number');
        $this->assertStringStartsWith('CERT-2026-', $certNo);
        $this->assertStringContainsString('Tanvir Ahmed', $issueRes->json('data.rendered_body'));

        // PDF generation works
        $pdfBinary = $this->get("/api/v1/certificates/{$certId}/pdf")->assertOk()->getContent();
        $this->assertStringStartsWith('%PDF-', $pdfBinary);

        // Cancellation preserves immutable record
        $this->postJson("/api/v1/certificates/{$certId}/cancel", [
            'reason' => 'Spelling correction required',
        ])->assertOk()->assertJsonPath('data.status', 'cancelled');

        $this->assertDatabaseHas('issued_certificates', [
            'id' => $certId,
            'certificate_number' => $certNo,
            'status' => 'cancelled',
        ]);

        // Reports hub across SRS §19.2 families + CSV export
        foreach (['students', 'admissions', 'roster', 'attendance', 'finance-collection', 'finance-due', 'results', 'promotions', 'teacher-assignments', 'library', 'audit-activity'] as $family) {
            $this->getJson("/api/v1/reports/{$family}")->assertOk()->assertJsonPath('data.family', $family);
        }

        $csvRes = $this->get('/api/v1/reports/students?export=csv')->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvRes->headers->get('Content-Type'));
        $this->assertStringContainsString($student->student_id_code, $csvRes->streamedContent());

        // Teacher lacks reports.view -> 403
        Sanctum::actingAs($this->teacher);
        $this->getJson('/api/v1/reports/students')->assertForbidden();
    }
}
