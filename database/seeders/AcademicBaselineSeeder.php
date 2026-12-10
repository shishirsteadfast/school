<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\ClassSubject;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Section;
use App\Models\Subject;
use Illuminate\Database\Seeder;

class AcademicBaselineSeeder extends Seeder
{
    public function run(): void
    {
        $session2025 = AcademicSession::query()->firstOrCreate(
            ['name' => '2025'],
            [
                'name_bn' => '২০২৫',
                'start_date' => '2025-01-01',
                'end_date' => '2025-12-31',
                'is_current' => false,
                'status' => 'closed',
                'closed_at' => '2025-12-31 17:00:00',
            ]
        );

        $session2026 = AcademicSession::query()->firstOrCreate(
            ['name' => '2026'],
            [
                'name_bn' => '২০২৬',
                'start_date' => '2026-01-01',
                'end_date' => '2026-12-31',
                'is_current' => true,
                'status' => 'active',
            ]
        );

        SchoolSetting::query()
            ->where('key', 'academic.current_session_id')
            ->update(['value' => (string) $session2026->id]);

        $classes = [
            ['PLAY', 'Play', 'প্লে', 1, 'Pre-Primary'],
            ['NURSERY', 'Nursery', 'নার্সারি', 2, 'Pre-Primary'],
            ['KG', 'KG', 'কেজি', 3, 'Pre-Primary'],
            ['C1', 'Class 1', 'প্রথম শ্রেণি', 4, 'Primary'],
            ['C2', 'Class 2', 'দ্বিতীয় শ্রেণি', 5, 'Primary'],
            ['C3', 'Class 3', 'তৃতীয় শ্রেণি', 6, 'Primary'],
            ['C4', 'Class 4', 'চতুর্থ শ্রেণি', 7, 'Primary'],
            ['C5', 'Class 5', 'পঞ্চম শ্রেণি', 8, 'Primary'],
            ['C6', 'Class 6', 'ষষ্ঠ শ্রেণি', 9, 'Secondary'],
            ['C7', 'Class 7', 'সপ্তম শ্রেণি', 10, 'Secondary'],
            ['C8', 'Class 8', 'অষ্টম শ্রেণি', 11, 'Secondary'],
            ['C9', 'Class 9', 'নবম শ্রেণি', 12, 'Secondary'],
            ['C10', 'Class 10', 'দশম শ্রেণি', 13, 'Secondary'],
        ];

        $classModels = [];
        foreach ($classes as [$code, $name, $nameBn, $seq, $category]) {
            $class = SchoolClass::query()->firstOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'name_bn' => $nameBn,
                    'sequence' => $seq,
                    'level_category' => $category,
                    'capacity' => 60,
                    'is_active' => true,
                ]
            );
            $classModels[$code] = $class;

            foreach ([['A', 'Section A', 'শাখা ক'], ['B', 'Section B', 'শাখা খ']] as [$secCode, $secName, $secBn]) {
                Section::query()->firstOrCreate(
                    [
                        'school_class_id' => $class->id,
                        'academic_session_id' => null,
                        'code' => $secCode,
                    ],
                    [
                        'name' => $secName,
                        'name_bn' => $secBn,
                        'capacity' => 30,
                        'is_active' => true,
                    ]
                );
            }
        }

        $subjects = [
            ['BAN', 'Bangla', 'বাংলা', 'Compulsory'],
            ['ENG', 'English', 'ইংরেজি', 'Compulsory'],
            ['MATH', 'Mathematics', 'গণিত', 'Compulsory'],
            ['SCI', 'General Science', 'সাধারণ বিজ্ঞান', 'Compulsory'],
            ['BGS', 'Bangladesh & Global Studies', 'বাংলাদেশ ও বিশ্বপরিচয়', 'Compulsory'],
            ['REL', 'Religion & Moral Education', 'ধর্ম ও নৈতিক শিক্ষা', 'Compulsory'],
            ['ICT', 'Information & Communication Technology', 'তথ্য ও যোগাযোগ প্রযুক্তি', 'Compulsory'],
            ['AGR', 'Agriculture Studies', 'কৃষিশিক্ষা', 'Optional'],
        ];

        $subjectModels = [];
        foreach ($subjects as [$code, $name, $nameBn, $category]) {
            $subjectModels[$code] = Subject::query()->firstOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'name_bn' => $nameBn,
                    'category' => $category,
                    'is_active' => true,
                ]
            );
        }

        foreach ($classModels as $code => $schoolClass) {
            $assignedCodes = in_array($code, ['PLAY', 'NURSERY', 'KG', 'C1', 'C2'], true)
                ? ['BAN', 'ENG', 'MATH']
                : (in_array($code, ['C3', 'C4', 'C5'], true)
                    ? ['BAN', 'ENG', 'MATH', 'SCI', 'BGS', 'REL']
                    : ['BAN', 'ENG', 'MATH', 'SCI', 'BGS', 'REL', 'ICT', 'AGR']);

            foreach ($assignedCodes as $subCode) {
                ClassSubject::query()->firstOrCreate(
                    [
                        'academic_session_id' => $session2026->id,
                        'school_class_id' => $schoolClass->id,
                        'subject_id' => $subjectModels[$subCode]->id,
                    ],
                    [
                        'is_optional' => $subCode === 'AGR',
                        'default_full_marks' => $subCode === 'ICT' ? 50.00 : 100.00,
                        'default_pass_marks' => $subCode === 'ICT' ? 17.00 : 33.00,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
