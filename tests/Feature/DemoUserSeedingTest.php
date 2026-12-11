<?php

namespace Tests\Feature;

use App\Domains\Student\Services\StudentService;
use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoUserSeedingTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_expected_demo_credentials_and_passwords(): void
    {
        $this->seed(DatabaseSeeder::class);

        $expectedEmailsByRole = [
            'admin@example.com' => 'Super Admin',
            'principal@example.com' => 'School Admin',
            'teacher@example.com' => 'Teacher',
            'teacher1@example.com' => 'Teacher',
            'student@example.com' => 'Student',
            'student1@example.com' => 'Student',
        ];

        foreach ($expectedEmailsByRole as $email => $role) {
            $user = User::query()->where('email', $email)->first();

            $this->assertNotNull($user, "Expected seeded user with email {$email}.");
            $this->assertTrue($user->hasRole($role), "Expected {$email} to have role {$role}.");
            $this->assertFalse($user->must_change_password);
            $this->assertNull($user->temporary_password_encrypted);
            $this->assertTrue(Hash::check('password', $user->password));

            $this->postJson('/api/v1/auth/token', [
                'identifier' => $email,
                'password' => 'password',
            ])->assertOk()
                ->assertJsonPath('data.user.email', $email);
        }

        $this->assertDatabaseHas('students', ['email' => 'student@example.com']);
        $this->assertDatabaseHas('students', ['email' => 'student1@example.com']);

        foreach (User::query()->get() as $user) {
            $this->assertTrue(Hash::check('password', $user->password));
            $this->assertFalse($user->must_change_password);
        }
    }

    public function test_direct_student_creation_without_password_still_issues_temporary_password(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::role('School Admin')->firstOrFail();
        $session = AcademicSession::query()->where('is_current', true)->firstOrFail();
        $class = SchoolClass::query()->where('code', 'C6')->firstOrFail();
        $section = Section::query()->where('school_class_id', $class->id)->where('code', 'A')->first();

        $student = app(StudentService::class)->createStudent([
            'academic_session_id' => $session->id,
            'school_class_id' => $class->id,
            'section_id' => $section?->id,
            'name' => 'Non Seeded Student',
            'guardian_name' => 'Non Seeded Guardian',
            'guardian_phone' => '01733000099',
            'guardian_relationship' => 'father',
        ], $admin);

        $studentUser = $student->user()->firstOrFail();
        $guardianUser = $student->guardians()->firstOrFail()->user()->firstOrFail();

        $this->assertTrue($studentUser->must_change_password);
        $this->assertNotNull($studentUser->temporary_password_encrypted);
        $this->assertFalse(Hash::check('password', $studentUser->password));

        $this->assertTrue($guardianUser->must_change_password);
        $this->assertNotNull($guardianUser->temporary_password_encrypted);
        $this->assertFalse(Hash::check('password', $guardianUser->password));
    }
}
