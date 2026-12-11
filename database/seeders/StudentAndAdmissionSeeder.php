<?php

namespace Database\Seeders;

use App\Domains\Admission\Services\AdmissionService;
use App\Domains\Student\Services\StudentService;
use App\Models\AcademicSession;
use App\Models\AdmissionApplication;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;

class StudentAndAdmissionSeeder extends Seeder
{
    public function run(): void
    {
        if (Student::query()->exists()) {
            return;
        }

        $admin = User::role('School Admin')->first() ?? User::role('Super Admin')->firstOrFail();
        $session = AcademicSession::query()->where('is_current', true)->firstOrFail();

        $studentService = app(StudentService::class);
        $admissionService = app(AdmissionService::class);

        $class1 = SchoolClass::query()->where('code', 'C1')->firstOrFail();
        $class1SecA = Section::query()->where('school_class_id', $class1->id)->where('code', 'A')->first();

        $class6 = SchoolClass::query()->where('code', 'C6')->firstOrFail();
        $class6SecA = Section::query()->where('school_class_id', $class6->id)->where('code', 'A')->first();

        $students = [
            [
                'academic_session_id' => $session->id,
                'school_class_id' => $class1->id,
                'section_id' => $class1SecA?->id,
                'name' => 'Tanjim Ahmed',
                'name_bn' => 'তানজিম আহমেদ',
                'email' => 'student@example.com',
                'date_of_birth' => '2019-04-12',
                'gender' => 'male',
                'address' => 'Pandul, Ulipur, Kurigram',
                'guardian_name' => 'Md. Jahangir Alam',
                'guardian_name_bn' => 'মোঃ জাহাঙ্গীর আলম',
                'guardian_phone' => '01722000001',
                'guardian_relationship' => 'father',
            ],
            [
                'academic_session_id' => $session->id,
                'school_class_id' => $class6->id,
                'section_id' => $class6SecA?->id,
                'name' => 'Nusrat Jahan',
                'name_bn' => 'নুসরাত জাহান',
                'email' => 'student1@example.com',
                'date_of_birth' => '2014-08-22',
                'gender' => 'female',
                'phone' => '01722000002',
                'address' => 'Pandul-Khochabari Road, Ulipur, Kurigram',
                'guardian_name' => 'Selina Begum',
                'guardian_name_bn' => 'সেলিনা বেগম',
                'guardian_phone' => '01722000003',
                'guardian_relationship' => 'mother',
            ],
        ];

        foreach ($students as $idx => $studentData) {
            $email = $studentData['email'] ?? ($idx === 0 ? 'student@example.com' : "student{$idx}@example.com");

            $studentService->createStudent([
                ...$studentData,
                'email' => $email,
                'password' => 'password',
                'must_change_password' => false,
                'guardian_password' => 'password',
                'guardian_must_change_password' => false,
            ], $admin);
        }

        if (! AdmissionApplication::query()->exists()) {
            $admissionService->submitApplication([
                'academic_session_id' => $session->id,
                'requested_class_id' => $class6->id,
                'student_name' => 'Sadia Islam',
                'student_name_bn' => 'সাদিয়া ইসলাম',
                'date_of_birth' => '2014-11-05',
                'gender' => 'female',
                'guardian_name' => 'Md. Anwar Hossain',
                'guardian_name_bn' => 'মোঃ আনোয়ার হোসেন',
                'guardian_relationship' => 'father',
                'guardian_phone' => '01722000010',
                'address' => 'Pandul, Ulipur, Kurigram',
                'previous_school' => 'Pandul Govt. Primary School',
                'declaration_accepted' => true,
            ]);
        }
    }
}
