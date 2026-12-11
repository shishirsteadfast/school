<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use App\Models\TeacherProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class StaffAndDemoUsersSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        $superAdmin = User::query()->firstOrCreate(
            ['phone' => '01717728779'],
            [
                'name' => 'Super Administrator',
                'name_bn' => 'সুপার অ্যাডমিন',
                'email' => 'admin@example.com',
                'login_id' => 'SUPERADMIN',
                'password' => $password,
                'is_active' => true,
            ]
        );
        $superAdmin->syncRoles(['Super Admin']);

        $schoolAdmin = User::query()->firstOrCreate(
            ['phone' => '01700000002'],
            [
                'name' => 'Director & Principal',
                'name_bn' => 'পরিচালক ও প্রধান শিক্ষক',
                'email' => 'principal@example.com',
                'login_id' => 'ADMIN01',
                'password' => $password,
                'is_active' => true,
            ]
        );
        $schoolAdmin->syncRoles(['School Admin']);

        $accountant = User::query()->firstOrCreate(
            ['phone' => '01700000003'],
            [
                'name' => 'Kamal Hossain',
                'name_bn' => 'কামাল হোসেন',
                'email' => null,
                'login_id' => 'ACC01',
                'password' => $password,
                'is_active' => true,
            ]
        );
        $accountant->syncRoles(['Accountant']);

        $officeStaff = User::query()->firstOrCreate(
            ['phone' => '01700000004'],
            [
                'name' => 'Rafiqul Islam',
                'name_bn' => 'রফিকুল ইসলাম',
                'email' => null,
                'login_id' => 'OFFICE01',
                'password' => $password,
                'is_active' => true,
            ]
        );
        $officeStaff->syncRoles(['Office Staff']);

        $teachers = [
            [
                'phone' => '01711000001',
                'name' => 'Nasrin Akter',
                'name_bn' => 'নাসরিন আক্তার',
                'email' => 'teacher@example.com',
                'login_id' => 'TCH01',
                'code' => 'EMP-001',
                'designation' => 'Senior Assistant Teacher (Bangla)',
                'designation_bn' => 'সিনিয়র সহকারী শিক্ষক (বাংলা)',
                'qualification' => 'M.A. in Bangla, B.Ed',
                'specialization' => 'Bangla Literature',
                'class_code' => 'C6',
                'subject_code' => 'BAN',
            ],
            [
                'phone' => '01711000002',
                'name' => 'Mahmudul Hasan',
                'name_bn' => 'মাহমুদুল হাসান',
                'email' => 'teacher1@example.com',
                'login_id' => 'TCH02',
                'code' => 'EMP-002',
                'designation' => 'Assistant Teacher (Mathematics)',
                'designation_bn' => 'সহকারী শিক্ষক (গণিত)',
                'qualification' => 'M.Sc. in Mathematics',
                'specialization' => 'Mathematics & Science',
                'class_code' => 'C6',
                'subject_code' => 'MATH',
            ],
        ];

        $currentSession = AcademicSession::query()->where('is_current', true)->first();

        foreach ($teachers as $idx => $item) {
            $email = $item['email'] ?? ($idx === 0 ? 'teacher@example.com' : "teacher{$idx}@example.com");

            $teacher = User::query()->firstOrCreate(
                ['phone' => $item['phone']],
                [
                    'name' => $item['name'],
                    'name_bn' => $item['name_bn'],
                    'email' => $email,
                    'login_id' => $item['login_id'],
                    'password' => $password,
                    'is_active' => true,
                ]
            );
            $teacher->syncRoles(['Teacher']);

            TeacherProfile::query()->firstOrCreate(
                ['user_id' => $teacher->id],
                [
                    'employee_code' => $item['code'],
                    'designation' => $item['designation'],
                    'designation_bn' => $item['designation_bn'],
                    'qualification' => $item['qualification'],
                    'specialization' => $item['specialization'],
                    'joining_date' => '2020-01-15',
                    'show_on_public_directory' => true,
                    'display_order' => $idx + 1,
                    'is_active' => true,
                ]
            );

            if ($currentSession) {
                $class = SchoolClass::query()->where('code', $item['class_code'])->first();
                $section = $class ? Section::query()->where('school_class_id', $class->id)->where('code', 'A')->first() : null;
                $subject = Subject::query()->where('code', $item['subject_code'])->first();

                if ($class && $subject) {
                    TeacherAssignment::query()->firstOrCreate([
                        'academic_session_id' => $currentSession->id,
                        'teacher_id' => $teacher->id,
                        'school_class_id' => $class->id,
                        'section_id' => $section?->id,
                        'subject_id' => $subject->id,
                    ], [
                        'is_class_teacher' => $idx === 0,
                        'is_active' => true,
                    ]);
                }
            }
        }
    }
}
