<?php

namespace Tests\Feature\Phase4;

use App\Domains\Student\Services\StudentService;
use App\Models\AcademicSession;
use App\Models\RoutinePeriod;
use App\Models\SchoolClass;
use App\Models\SchoolDay;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\AcademicBaselineSeeder;
use Database\Seeders\AttendanceAndRoutineSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SchoolSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AttendanceAndRoutineTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $teacher;

    private AcademicSession $session;

    private SchoolClass $class6;

    private SchoolClass $class7;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RoleAndPermissionSeeder::class,
            SchoolSettingsSeeder::class,
            AcademicBaselineSeeder::class,
            AttendanceAndRoutineSeeder::class,
        ]);

        $this->admin = User::factory()->create(['phone' => '01833000001']);
        $this->admin->assignRole('School Admin');

        $this->teacher = User::factory()->create(['phone' => '01833000002', 'name' => 'Teacher One']);
        $this->teacher->assignRole('Teacher');

        $this->session = AcademicSession::query()->where('is_current', true)->firstOrFail();
        $this->class6 = SchoolClass::query()->where('code', 'C6')->firstOrFail();
        $this->class7 = SchoolClass::query()->where('code', 'C7')->firstOrFail();
    }

    public function test_student_bulk_attendance_duplicate_guard_correction_and_percentage(): void
    {
        $studentService = app(StudentService::class);
        $s1 = $studentService->createStudent([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class6->id,
            'name' => 'Student One',
            'guardian_name' => 'G1',
            'guardian_phone' => '01833000011',
            'guardian_relationship' => 'father',
        ], $this->admin);

        $s2 = $studentService->createStudent([
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class6->id,
            'name' => 'Student Two',
            'guardian_name' => 'G2',
            'guardian_phone' => '01833000012',
            'guardian_relationship' => 'mother',
        ], $this->admin);

        Sanctum::actingAs($this->teacher);

        $date = now()->toDateString();

        $markRes = $this->postJson('/api/v1/attendance/students', [
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class6->id,
            'attendance_date' => $date,
            'entries' => [
                ['student_id' => $s1->id, 'status_code' => 'present'],
                ['student_id' => $s2->id, 'status_code' => 'absent'],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.marked_count', 2);

        // Duplicate entry on same day/session is blocked
        $this->postJson('/api/v1/attendance/students', [
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class6->id,
            'attendance_date' => $date,
            'entries' => [
                ['student_id' => $s1->id, 'status_code' => 'absent'],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('code', 'DUPLICATE_ATTENDANCE');

        $att2Id = $markRes->json('data.records.1.id');

        // Teacher lacks attendance.correct
        $this->postJson("/api/v1/attendance/students/{$att2Id}/correct", [
            'status_code' => 'late',
            'reason' => 'Arrived late due to rain',
        ])->assertForbidden();

        // Admin with attendance.correct updates attendance & creates correction audit
        Sanctum::actingAs($this->admin);
        $this->postJson("/api/v1/attendance/students/{$att2Id}/correct", [
            'status_code' => 'late',
            'reason' => 'Arrived late due to rain',
        ])->assertOk()
            ->assertJsonPath('data.status_code', 'late');

        $this->assertDatabaseHas('student_attendance_corrections', [
            'student_attendance_id' => $att2Id,
            'from_status_code' => 'absent',
            'to_status_code' => 'late',
        ]);

        // Summary counts late toward attendance percentage (100%)
        $this->getJson("/api/v1/students/{$s2->id}/attendance-summary?academic_session_id={$this->session->id}")
            ->assertOk()
            ->assertJsonPath('data.attendance_percentage', 100);
    }

    public function test_routine_creation_teacher_conflict_validation_and_pdf(): void
    {
        Sanctum::actingAs($this->admin);

        $r1 = $this->postJson('/api/v1/routines', [
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class6->id,
            'title' => 'Class 6 Routine 2026',
        ])->assertCreated()->json('data.id');

        $r2 = $this->postJson('/api/v1/routines', [
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class7->id,
            'title' => 'Class 7 Routine 2026',
        ])->assertCreated()->json('data.id');

        $sunday = SchoolDay::query()->where('day_of_week', 0)->firstOrFail();
        $period1 = RoutinePeriod::query()->where('period_number', 1)->firstOrFail();
        $bangla = Subject::query()->where('code', 'BAN')->firstOrFail();
        $math = Subject::query()->where('code', 'MATH')->firstOrFail();

        $this->postJson("/api/v1/routines/{$r1}/entries", [
            'school_day_id' => $sunday->id,
            'routine_period_id' => $period1->id,
            'subject_id' => $bangla->id,
            'teacher_id' => $this->teacher->id,
            'room_number' => '101',
        ])->assertOk();

        // Assigning same teacher in Class 7 at exact same day + period fails with conflict
        $this->postJson("/api/v1/routines/{$r2}/entries", [
            'school_day_id' => $sunday->id,
            'routine_period_id' => $period1->id,
            'subject_id' => $math->id,
            'teacher_id' => $this->teacher->id,
            'room_number' => '102',
        ])->assertStatus(422)
            ->assertJsonPath('code', 'TEACHER_ROUTINE_CONFLICT');

        $this->postJson("/api/v1/routines/{$r1}/publish", ['is_published' => true])->assertOk();

        $pdf = $this->get("/api/v1/routines/{$r1}/pdf")->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
    }
}
