<?php

namespace Database\Seeders;

use App\Domains\Exam\Services\ExamConfigurationService;
use App\Models\ExamType;
use App\Models\GradingScale;
use App\Models\SchoolSetting;
use Illuminate\Database\Seeder;

class ExamAndResultSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(ExamConfigurationService::class);

        $types = [
            ['HALF_YEARLY', 'Half Yearly Examination', 'অর্ধবার্ষিক পরীক্ষা', false],
            ['ANNUAL', 'Annual Examination', 'বার্ষিক পরীক্ষা', true],
            ['CLASS_TEST', 'Class Test', 'শ্রেণি পরীক্ষা', false],
            ['MODEL_TEST', 'Model Test', 'মডেল টেস্ট', false],
        ];

        foreach ($types as [$code, $name, $nameBn, $isFinal]) {
            if (! ExamType::query()->where('code', $code)->exists()) {
                $service->createExamType([
                    'code' => $code,
                    'name' => $name,
                    'name_bn' => $nameBn,
                    'is_final_exam' => $isFinal,
                ]);
            }
        }

        if (! GradingScale::query()->where('is_default', true)->exists()) {
            $scale = $service->createGradingScale([
                'name' => 'Bangladesh National Standard (GPA 5.00)',
                'name_bn' => 'বাংলাদেশ জাতীয় গ্রেডিং স্কেল (৫.০০)',
                'max_gpa' => 5.00,
                'is_default' => true,
            ], [
                ['letter_grade' => 'A+', 'grade_point' => 5.00, 'min_percentage' => 80, 'max_percentage' => 100, 'is_passing' => true, 'remarks' => 'Outstanding'],
                ['letter_grade' => 'A', 'grade_point' => 4.00, 'min_percentage' => 70, 'max_percentage' => 79.99, 'is_passing' => true, 'remarks' => 'Excellent'],
                ['letter_grade' => 'A-', 'grade_point' => 3.50, 'min_percentage' => 60, 'max_percentage' => 69.99, 'is_passing' => true, 'remarks' => 'Very Good'],
                ['letter_grade' => 'B', 'grade_point' => 3.00, 'min_percentage' => 50, 'max_percentage' => 59.99, 'is_passing' => true, 'remarks' => 'Good'],
                ['letter_grade' => 'C', 'grade_point' => 2.00, 'min_percentage' => 40, 'max_percentage' => 49.99, 'is_passing' => true, 'remarks' => 'Satisfactory'],
                ['letter_grade' => 'D', 'grade_point' => 1.00, 'min_percentage' => 33, 'max_percentage' => 39.99, 'is_passing' => true, 'remarks' => 'Pass'],
                ['letter_grade' => 'F', 'grade_point' => 0.00, 'min_percentage' => 0, 'max_percentage' => 32.99, 'is_passing' => false, 'remarks' => 'Fail'],
            ]);

            SchoolSetting::query()
                ->where('key', 'results.default_grading_scale_id')
                ->update(['value' => (string) $scale->id]);
        }
    }
}
