<?php

namespace Tests\Feature\Phase2;

use App\Models\AcademicSession;
use App\Models\AdmissionApplication;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\AcademicBaselineSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SchoolSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdmissionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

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

        $this->admin = User::factory()->create(['phone' => '01788000001']);
        $this->admin->assignRole('School Admin');

        $this->class6 = SchoolClass::query()->where('code', 'C6')->firstOrFail();
        $this->sectionA = Section::query()->where('school_class_id', $this->class6->id)->where('code', 'A')->firstOrFail();
    }

    public function test_scenario_b_admission_submit_reject_and_atomic_approval(): void
    {
        // 1. Public applicant submits two applications (without optional email)
        $app1Res = $this->postJson('/api/v1/public/admissions/apply', [
            'requested_class_id' => $this->class6->id,
            'student_name' => 'Rejected Applicant',
            'student_name_bn' => 'বাতিলকৃত আবেদনকারী',
            'date_of_birth' => '2014-05-10',
            'gender' => 'male',
            'guardian_name' => 'Md. Kamal',
            'guardian_relationship' => 'father',
            'guardian_phone' => '01788000010',
            'guardian_email' => null,
            'address' => 'Shantipur, Tangail',
            'declaration_accepted' => true,
        ])->assertCreated();

        $app1Id = $app1Res->json('data.id');

        $app2Res = $this->postJson('/api/v1/public/admissions/apply', [
            'requested_class_id' => $this->class6->id,
            'student_name' => 'Tasnim Sultana',
            'student_name_bn' => 'তাসনিম সুলতানা',
            'date_of_birth' => '2014-07-19',
            'gender' => 'female',
            'guardian_name' => 'Habibur Rahman',
            'guardian_relationship' => 'father',
            'guardian_phone' => '01788000020',
            'guardian_email' => null,
            'address' => 'Kalihati, Tangail',
            'declaration_accepted' => true,
        ])->assertCreated();

        $app2Id = $app2Res->json('data.id');

        Sanctum::actingAs($this->admin);

        // 2. Reject first application -> zero student record created
        $this->postJson("/api/v1/admissions/{$app1Id}/reject", [
            'rejection_reason' => 'Incomplete birth certificate.',
        ])->assertOk()
            ->assertJsonPath('data.status', 'rejected');

        $this->assertSame(0, Student::query()->count());

        // 3. Approve second application -> Student, Enrollment, Guardian, and Portal Accounts created atomically
        $approveRes = $this->postJson("/api/v1/admissions/{$app2Id}/approve", [
            'section_id' => $this->sectionA->id,
        ])->assertOk();

        $studentIdCode = $approveRes->json('data.student.student_id_code');
        $studentTempPass = $approveRes->json('data.credentials.student.temporary_password');
        $guardianTempPass = $approveRes->json('data.credentials.guardian.temporary_password');

        $this->assertNotEmpty($studentIdCode);
        $this->assertSame(1, $approveRes->json('data.enrollment.class_roll'));
        $this->assertNotEmpty($studentTempPass);
        $this->assertNotEmpty($guardianTempPass);

        // 4. Duplicate approval prevented
        $this->postJson("/api/v1/admissions/{$app2Id}/approve", [
            'section_id' => $this->sectionA->id,
        ])->assertStatus(422)
            ->assertJsonPath('code', 'DUPLICATE_APPROVAL');

        // 5. Both Student (via student_id_code) and Guardian (via phone) can authenticate immediately
        $this->postJson('/api/v1/auth/token', [
            'identifier' => $studentIdCode,
            'password' => $studentTempPass,
        ])->assertOk();

        $this->postJson('/api/v1/auth/token', [
            'identifier' => '01788000020',
            'password' => $guardianTempPass,
        ])->assertOk();
    }

    public function test_admission_validation_respects_dynamic_form_configuration(): void
    {
        $fields = json_decode((string) SchoolSetting::query()->where('key', 'admissions.form_fields')->value('value'), true);
        $fields['previous_school'] = ['enabled' => true, 'required' => true];
        SchoolSetting::query()->where('key', 'admissions.form_fields')->update(['value' => json_encode($fields)]);

        $session = AcademicSession::query()->where('is_current', true)->firstOrFail();

        $this->postJson('/api/v1/public/admissions/apply', [
            'academic_session_id' => $session->id,
            'requested_class_id' => $this->class6->id,
            'student_name' => 'Missing Previous School',
            'student_name_bn' => 'নতুন শিক্ষার্থী',
            'date_of_birth' => '2015-01-01',
            'gender' => 'male',
            'guardian_name' => 'Parent Name',
            'guardian_relationship' => 'father',
            'guardian_phone' => '01788000099',
            'address' => 'Tangail',
            'declaration_accepted' => true,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['previous_school']);

        $this->assertSame(0, AdmissionApplication::query()->count());
    }

    public function test_replica_admission_extra_data_transfers_on_approval_and_generates_form_pdf(): void
    {
        $session = AcademicSession::query()->where('is_current', true)->firstOrFail();

        $applyRes = $this->postJson('/api/v1/public/admissions/apply', [
            'academic_session_id' => $session->id,
            'requested_class_id' => $this->class6->id,
            'student_name' => 'Arafat Hossain',
            'student_name_bn' => 'আরাফাত হোসেন',
            'date_of_birth' => '2016-03-15',
            'gender' => 'male',
            'guardian_name' => 'Md. Rafiqul Islam',
            'guardian_relationship' => 'father',
            'guardian_phone' => '01788000088',
            'address' => 'পান্ডুল, উলিপুর, কুড়িগ্রাম',
            'previous_school' => 'পান্ডুল সরকারি প্রাথমিক বিদ্যালয়',
            'declaration_accepted' => true,
            'extra_data' => [
                'birth_registration_no' => '20161234567890123',
                'father_name' => 'মোঃ রফিকুল ইসলাম',
                'father_occupation' => 'কৃষি',
                'father_phone' => '01788000088',
                'mother_name' => 'মোছাঃ রাহেলা বেগম',
                'mother_occupation' => 'গৃহিণী',
                'mother_phone' => '01788000089',
                'previous_result' => 'GPA 5.00',
                'tc_number' => 'TC-2026-11',
                'tc_date' => '2026-01-10',
            ],
        ])->assertCreated()
            ->assertJsonPath('data.extra_data.father_name', 'মোঃ রফিকুল ইসলাম')
            ->assertJsonPath('data.extra_data.birth_registration_no', '20161234567890123');

        $applicationId = $applyRes->json('data.id');

        Sanctum::actingAs($this->admin);

        // 1. Official replica admission form PDF downloads cleanly
        $pdfRes = $this->get("/api/v1/admissions/{$applicationId}/pdf");
        $pdfRes->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());

        // 2. Approval transfers father_name, mother_name, and birth_registration_no to Student
        $approveRes = $this->postJson("/api/v1/admissions/{$applicationId}/approve", [
            'section_id' => $this->sectionA->id,
        ])->assertOk();

        $studentId = $approveRes->json('data.student.id');
        $student = Student::query()->findOrFail($studentId);
        $this->assertSame('মোঃ রফিকুল ইসলাম', $student->father_name);
        $this->assertSame('মোছাঃ রাহেলা বেগম', $student->mother_name);
        $this->assertSame('20161234567890123', $student->birth_registration_no);
    }

    public function test_public_home_exposes_dynamic_barnomala_branding_features_and_social_links(): void
    {
        $homeRes = $this->getJson('/api/v1/public/home')->assertOk();
        $settings = $homeRes->json('data.settings');

        $this->assertSame('barnomalamodelschool@gmail.com', $settings['school.email'] ?? null);
        $this->assertSame('01717-728779', $settings['school.phone'] ?? null);
        $this->assertIsArray($settings['website.features_bn'] ?? null);
        $this->assertCount(10, $settings['website.features_bn']);
        $this->assertNotEmpty($settings['school.logo_url'] ?? null);

        // Update social links & dynamic badge via settings API and verify reflection
        Sanctum::actingAs($this->admin);

        $this->putJson('/api/v1/settings', [
            'settings' => [
                'social.facebook_url' => 'https://facebook.com/barnomalamodelschool',
                'website.admission_badge_bn' => 'নার্সারি থেকে ৫ম শ্রেণি — ভর্তি চলছে ২০২৬',
            ],
        ])->assertOk();

        $updatedRes = $this->getJson('/api/v1/public/home')->assertOk();
        $updatedSettings = $updatedRes->json('data.settings');

        $this->assertSame('https://facebook.com/barnomalamodelschool', $updatedSettings['social.facebook_url'] ?? null);
        $this->assertSame('নার্সারি থেকে ৫ম শ্রেণি — ভর্তি চলছে ২০২৬', $updatedSettings['website.admission_badge_bn'] ?? null);
    }
}
