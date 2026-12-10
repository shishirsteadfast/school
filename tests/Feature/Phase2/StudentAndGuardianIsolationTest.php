<?php

namespace Tests\Feature\Phase2;

use App\Domains\Student\Services\StudentService;
use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\User;
use Database\Seeders\AcademicBaselineSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SchoolSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudentAndGuardianIsolationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private AcademicSession $session;

    private SchoolClass $class6;

    private Section $sectionA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RoleAndPermissionSeeder::class,
            SchoolSettingsSeeder::class,
            AcademicBaselineSeeder::class,
        ]);

        $this->admin = User::factory()->create(['phone' => '01799000001']);
        $this->admin->assignRole('School Admin');

        $this->session = AcademicSession::query()->where('is_current', true)->firstOrFail();
        $this->class6 = SchoolClass::query()->where('code', 'C6')->firstOrFail();
        $this->sectionA = Section::query()->where('school_class_id', $this->class6->id)->where('code', 'A')->firstOrFail();
    }

    public function test_scenario_i_parent_portal_data_isolation_and_verification_requirement(): void
    {
        $studentService = app(StudentService::class);

        $studentA = $studentService->createStudent([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class6->id,
            'section_id' => $this->sectionA->id,
            'name' => 'Student Alpha',
            'guardian_name' => 'Guardian Alpha',
            'guardian_phone' => '01799000011',
            'guardian_relationship' => 'father',
        ], $this->admin);

        $studentB = $studentService->createStudent([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class6->id,
            'section_id' => $this->sectionA->id,
            'name' => 'Student Beta',
            'guardian_name' => 'Guardian Beta',
            'guardian_phone' => '01799000012',
            'guardian_relationship' => 'mother',
        ], $this->admin);

        $guardianA = $studentA->guardians()->firstOrFail();
        $guardianAUser = $guardianA->user()->firstOrFail();

        // Guardian A can view own verified linked child
        Sanctum::actingAs($guardianAUser);
        $this->getJson("/api/v1/students/{$studentA->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $studentA->id);

        // Guardian A cannot view unrelated Student B
        $this->getJson("/api/v1/students/{$studentB->id}")->assertForbidden();

        // If Guardian A's link is unverified, access is blocked
        Sanctum::actingAs($this->admin);
        $this->patchJson("/api/v1/students/{$studentA->id}/guardians/{$guardianA->id}/verify", [
            'is_verified' => false,
        ])->assertOk();

        Sanctum::actingAs($guardianAUser);
        $this->getJson("/api/v1/students/{$studentA->id}")->assertForbidden();
    }

    public function test_transfer_preserves_student_and_enrollment_history_and_enforces_active_roll_uniqueness(): void
    {
        $studentService = app(StudentService::class);

        $student1 = $studentService->createStudent([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class6->id,
            'section_id' => $this->sectionA->id,
            'class_roll' => 5,
            'name' => 'Roll Five Student',
            'guardian_name' => 'Parent Five',
            'guardian_phone' => '01799000021',
            'guardian_relationship' => 'father',
        ], $this->admin);

        // Attempting to enroll another active student with same class_roll 5 fails
        Sanctum::actingAs($this->admin);
        $this->postJson('/api/v1/students', [
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class6->id,
            'section_id' => $this->sectionA->id,
            'class_roll' => 5,
            'name' => 'Duplicate Roll Student',
            'guardian_name' => 'Parent Dup',
            'guardian_phone' => '01799000022',
            'guardian_relationship' => 'father',
        ])->assertStatus(422)
            ->assertJsonPath('code', 'DUPLICATE_CLASS_ROLL');

        // Transfer student 1 preserves profile & history
        $this->postJson("/api/v1/students/{$student1->id}/status", [
            'status' => 'transferred',
            'reason' => 'Family relocated to Dhaka',
            'transfer_date' => '2026-06-01',
            'destination_school' => 'Dhaka Model High School',
        ])->assertOk()
            ->assertJsonPath('data.status', 'transferred');

        $this->assertDatabaseHas('students', ['id' => $student1->id, 'status' => 'transferred']);
        $this->assertDatabaseHas('enrollments', ['student_id' => $student1->id, 'status' => 'transferred', 'class_roll' => 5]);
        $this->assertDatabaseHas('student_status_histories', ['student_id' => $student1->id, 'to_status' => 'transferred']);
    }
}
