<?php

namespace Tests\Feature\Phase7;

use App\Domains\Fee\Services\InvoiceAndPaymentService;
use App\Domains\Student\Services\StudentService;
use App\Models\AcademicSession;
use App\Models\CmsPage;
use App\Models\Exam;
use App\Models\ExamType;
use App\Models\FeeType;
use App\Models\Guardian;
use App\Models\Notice;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use App\Models\TeacherProfile;
use App\Models\User;
use Database\Seeders\AcademicBaselineSeeder;
use Database\Seeders\ContentSeeder;
use Database\Seeders\ExamAndResultSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SchoolSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PublicWebsiteAndPortalIsolationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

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
            ContentSeeder::class,
        ]);

        $this->admin = User::factory()->create(['phone' => '01877000001']);
        $this->admin->assignRole('School Admin');

        $this->session = AcademicSession::query()->where('is_current', true)->firstOrFail();
        $this->class3 = SchoolClass::query()->where('code', 'C3')->firstOrFail();
    }

    public function test_public_website_exposes_only_published_privacy_safe_content_and_accepts_contact_form(): void
    {
        $teacherUser = User::factory()->create([
            'name' => 'Public Teacher',
            'phone' => '01877999888',
            'email' => 'secret@teacher.local',
        ]);
        $teacherUser->assignRole('Teacher');
        TeacherProfile::create([
            'user_id' => $teacherUser->id,
            'employee_code' => 'EMP-701',
            'designation' => 'Senior Teacher',
            'show_on_public_directory' => true,
            'is_active' => true,
        ]);

        $draftNotice = Notice::create([
            'title' => 'Internal Draft Notice',
            'body' => 'Should stay hidden',
            'audience' => 'all',
            'is_published' => false,
        ]);
        CmsPage::create([
            'slug' => 'draft-secret',
            'title' => 'Hidden Page',
            'body' => 'Draft body',
            'is_published' => false,
        ]);

        // Public home & about succeed
        $this->getJson('/api/v1/public/home')->assertOk()->assertJsonPath('data.current_session.id', $this->session->id);
        $this->getJson('/api/v1/public/pages/about')->assertOk();
        $this->getJson('/api/v1/public/academics')->assertOk();

        // Teacher directory NEVER leaks teacher phone or email
        $teachersRes = $this->getJson('/api/v1/public/teachers')->assertOk();
        $this->assertStringNotContainsString('01877999888', $teachersRes->getContent());
        $this->assertStringNotContainsString('secret@teacher.local', $teachersRes->getContent());

        // Draft notice & page return 404
        $this->getJson("/api/v1/public/notices/{$draftNotice->id}")->assertNotFound();
        $this->getJson('/api/v1/public/pages/draft-secret')->assertNotFound();

        // Contact form requires mandatory phone and stores message
        $this->postJson('/api/v1/public/contact', [
            'name' => 'Parent Inquiry',
            'subject' => 'Bus timing',
            'message' => 'What time does school start?',
        ])->assertUnprocessable();

        $this->postJson('/api/v1/public/contact', [
            'name' => 'Parent Inquiry',
            'phone' => '01877000777',
            'subject' => 'School Timing',
            'message' => 'What time does school open?',
        ])->assertCreated();

        $this->assertDatabaseHas('contact_messages', ['phone' => '01877000777', 'status' => 'new']);
    }

    public function test_parent_portal_enforces_strict_verified_child_isolation(): void
    {
        $studentService = app(StudentService::class);

        $child1 = $studentService->createStudent([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class3->id,
            'name' => 'Verified Child One',
            'guardian_name' => 'Main Guardian',
            'guardian_phone' => '01877000100',
        ], $this->admin);

        /** @var Guardian $guardian */
        $guardian = Guardian::query()->where('phone', '01877000100')->firstOrFail();
        $guardianUser = User::factory()->create(['phone' => '01877000100']);
        $guardianUser->assignRole('Parent / Guardian');
        $guardian->update(['user_id' => $guardianUser->id]);

        $child2 = $studentService->createStudent([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class3->id,
            'name' => 'Verified Child Two',
            'guardian_name' => 'Main Guardian',
            'guardian_phone' => '01877000100',
        ], $this->admin);

        // Unverified child linked to same guardian
        $unverifiedChild = $studentService->createStudent([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class3->id,
            'name' => 'Unverified Child',
            'guardian_name' => 'Alt Phone',
            'guardian_phone' => '01877000199',
        ], $this->admin);
        $guardian->students()->attach($unverifiedChild->id, [
            'relationship' => 'uncle',
            'is_primary' => false,
            'is_verified' => false,
        ]);

        // Completely unrelated student
        $otherChild = $studentService->createStudent([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class3->id,
            'name' => 'Unrelated Student',
            'guardian_name' => 'Stranger',
            'guardian_phone' => '01877000200',
        ], $this->admin);

        Sanctum::actingAs($guardianUser);

        $listRes = $this->getJson('/api/v1/portal/guardian/children')->assertOk();
        $childIds = collect($listRes->json('data.children'))->pluck('id')->all();
        $this->assertContains($child1->id, $childIds);
        $this->assertContains($child2->id, $childIds);
        $this->assertNotContains($unverifiedChild->id, $childIds);
        $this->assertNotContains($otherChild->id, $childIds);

        $this->getJson("/api/v1/portal/guardian/children/{$child1->id}")->assertOk()->assertJsonPath('data.student.id', $child1->id);
        $this->getJson("/api/v1/portal/guardian/children/{$unverifiedChild->id}")->assertForbidden();
        $this->getJson("/api/v1/portal/guardian/children/{$otherChild->id}")->assertForbidden();
    }

    public function test_student_teacher_and_admin_dashboard_scoping(): void
    {
        $studentService = app(StudentService::class);
        $s1 = $studentService->createStudent([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class3->id,
            'name' => 'Portal Student',
            'guardian_name' => 'P1',
            'guardian_phone' => '01877000301',
        ], $this->admin);
        $s2 = $studentService->createStudent([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class3->id,
            'name' => 'Other Student',
            'guardian_name' => 'P2',
            'guardian_phone' => '01877000302',
        ], $this->admin);

        $studentUser = User::factory()->create(['phone' => '01877000311']);
        $studentUser->assignRole('Student');
        $s1->update(['user_id' => $studentUser->id]);

        // Issued invoice must accurately appear in student portal due, admin dashboard due, and reports hub
        $feeType = FeeType::create([
            'name' => 'Monthly Tuition',
            'code' => 'TUIT_PORTAL',
            'category' => 'tuition',
            'collection_frequency' => 'monthly',
            'default_amount' => 500,
            'is_active' => true,
        ]);
        app(InvoiceAndPaymentService::class)->generateInvoice(
            $s1,
            ['academic_session_id' => $this->session->id, 'issue_date' => now()->toDateString()],
            [['fee_type_id' => $feeType->id, 'amount' => 500, 'period_key' => '2026-06']],
            $this->admin
        );

        // Draft exam must stay hidden from student listing; published exam visible
        $examType = ExamType::query()->firstOrFail();
        $draftExam = Exam::create([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class3->id,
            'exam_type_id' => $examType->id,
            'name' => 'Secret Draft Exam',
            'status' => 'draft',
        ]);

        Sanctum::actingAs($studentUser);
        $this->getJson('/api/v1/portal/student')
            ->assertOk()
            ->assertJsonPath('data.student.id', $s1->id)
            ->assertJsonPath('data.finance.total_due', '500.00');
        $this->getJson('/api/v1/exams')->assertOk()->assertJsonMissing(['id' => $draftExam->id]);
        $this->getJson("/api/v1/portal/student?student_id={$s2->id}")->assertForbidden();
        $this->getJson('/api/v1/dashboard')->assertOk()->assertJsonPath('data.admin_metrics', null);
        $this->getJson('/api/v1/portal/teacher')->assertForbidden();

        // Teacher scoping
        $teacherUser = User::factory()->create(['phone' => '01877000322']);
        $teacherUser->assignRole('Teacher');
        $ban = Subject::query()->where('code', 'BAN')->firstOrFail();
        TeacherAssignment::create([
            'academic_session_id' => $this->session->id,
            'teacher_id' => $teacherUser->id,
            'school_class_id' => $this->class3->id,
            'subject_id' => $ban->id,
            'is_active' => true,
        ]);

        Sanctum::actingAs($teacherUser);
        $this->getJson('/api/v1/portal/teacher')
            ->assertOk()
            ->assertJsonCount(1, 'data.assignments');
        $this->getJson('/api/v1/cms/notices')->assertForbidden();

        // Admin dashboard & due report return live accurate outstanding due
        Sanctum::actingAs($this->admin);
        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.admin_metrics.active_students', 2)
            ->assertJsonPath('data.admin_metrics.total_outstanding_due', '500.00');
        $this->getJson('/api/v1/reports/finance-due')
            ->assertOk()
            ->assertJsonPath('data.rows.total', 1);
    }
}
