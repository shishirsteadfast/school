<?php

namespace Database\Seeders;

use App\Domains\Fee\Services\FeeConfigurationService;
use App\Models\AcademicSession;
use App\Models\FeeScheme;
use App\Models\FeeType;
use App\Models\PaymentMethod;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Database\Seeder;

class FeeAndAccountingSeeder extends Seeder
{
    public function run(): void
    {
        PaymentMethod::query()->firstOrCreate(
            ['code' => 'CASH'],
            [
                'name' => 'Cash',
                'name_bn' => 'নগদ',
                'is_default' => true,
                'is_active' => true,
                'instructions' => 'Pay cash directly at the school accounts office.',
            ]
        );

        PaymentMethod::query()->firstOrCreate(
            ['code' => 'BANK'],
            [
                'name' => 'Manual Bank Deposit',
                'name_bn' => 'ব্যাংক জমা (ম্যানুয়াল)',
                'is_default' => false,
                'is_active' => false,
                'instructions' => 'Bring bank deposit slip to accounts office for manual verification.',
            ]
        );

        $feeTypes = [
            ['TUITION', 'Monthly Tuition Fee', 'মাসিক বেতন', 'tuition', 'monthly', 500.00, true, true],
            ['ADMISSION', 'Admission Fee', 'ভর্তি ফি', 'admission', 'one_time', 1500.00, true, true],
            ['SESSION', 'Annual Session Fee', 'বার্ষিক সেশন ফি', 'other', 'yearly', 1000.00, true, true],
            ['EXAM', 'Examination Fee', 'পরীক্ষার ফি', 'exam', 'exam_event', 300.00, true, true],
            ['CLASS_TEST', 'Class Test Fee', 'শ্রেণি পরীক্ষা ফি', 'exam', 'exam_event', 100.00, false, true],
            ['PICNIC', 'Annual Picnic Fee', 'বার্ষিক বনভোজন ফি', 'event', 'exam_event', 400.00, false, true],
            ['CERTIFICATE', 'Certificate Fee', 'প্রত্যয়নপত্র / সনদ ফি', 'certificate', 'one_time', 200.00, false, false],
        ];

        $typeModels = [];
        foreach ($feeTypes as [$code, $name, $nameBn, $category, $freq, $amount, $mandatory, $discountEligible]) {
            $typeModels[$code] = FeeType::query()->firstOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'name_bn' => $nameBn,
                    'category' => $category,
                    'collection_frequency' => $freq,
                    'default_amount' => $amount,
                    'is_mandatory' => $mandatory,
                    'is_refundable' => false,
                    'is_discount_eligible' => $discountEligible,
                    'is_active' => true,
                ]
            );
        }

        $session = AcademicSession::query()->where('is_current', true)->first();
        $admin = User::role('Super Admin')->first();
        if ($session) {
            $service = app(FeeConfigurationService::class);
            $classes = SchoolClass::query()->where('is_active', true)->get();

            foreach ($classes as $class) {
                $tuitionAmount = $class->sequence <= 3 ? 400 : ($class->sequence <= 8 ? 500 : 700);
                $service->upsertFeeStructure([
                    'academic_session_id' => $session->id,
                    'school_class_id' => $class->id,
                    'fee_type_id' => $typeModels['TUITION']->id,
                    'amount' => $tuitionAmount,
                    'due_day' => 10,
                ], $admin);
            }

            if (! FeeScheme::query()->where('code', 'STAFF25')->exists()) {
                $service->createFeeScheme([
                    'name' => 'Staff Student',
                    'name_bn' => 'শিক্ষক-কর্মচারী সন্তান ছাড়',
                    'code' => 'STAFF25',
                    'description' => '25% discount on tuition and exam fees for school staff wards.',
                    'benefit_type' => 'percentage',
                    'priority' => 20,
                ], [
                    [
                        'fee_type_id' => $typeModels['TUITION']->id,
                        'discount_type' => 'percentage',
                        'discount_value' => 25,
                    ],
                    [
                        'fee_type_id' => $typeModels['EXAM']->id,
                        'discount_type' => 'percentage',
                        'discount_value' => 25,
                    ],
                ], $admin);
            }

            if (! FeeScheme::query()->where('code', 'PARTIAL_TUITION')->exists()) {
                $service->createFeeScheme([
                    'name' => 'Partial Fee Concession',
                    'name_bn' => 'আংশিক বেতন মওকুফ',
                    'code' => 'PARTIAL_TUITION',
                    'description' => '100% monthly tuition waiver while picnic and class tests remain payable.',
                    'benefit_type' => 'full_waiver',
                    'priority' => 15,
                ], [
                    [
                        'fee_type_id' => $typeModels['TUITION']->id,
                        'discount_type' => 'full_waiver',
                        'discount_value' => 100,
                        'is_exempt' => true,
                    ],
                ], $admin);
            }

            if (! FeeScheme::query()->where('code', 'FULL_WAIVER')->exists()) {
                $service->createFeeScheme([
                    'name' => 'Full Fee Waiver',
                    'name_bn' => 'সম্পূর্ণ ফি মওকুফ',
                    'code' => 'FULL_WAIVER',
                    'description' => '100% waiver for all discount-eligible fees.',
                    'benefit_type' => 'full_waiver',
                    'priority' => 10,
                ], [
                    [
                        'fee_type_id' => null,
                        'discount_type' => 'full_waiver',
                        'discount_value' => 100,
                        'is_exempt' => true,
                    ],
                ], $admin);
            }
        }
    }
}
