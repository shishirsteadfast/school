<?php

namespace Database\Seeders;

use App\Models\PromotionRule;
use App\Models\SchoolClass;
use Illuminate\Database\Seeder;

class PromotionRuleSeeder extends Seeder
{
    public function run(): void
    {
        $classes = SchoolClass::query()
            ->where('is_active', true)
            ->orderBy('sequence')
            ->get()
            ->values();

        if ($classes->isEmpty()) {
            return;
        }

        for ($i = 0; $i < $classes->count() - 1; $i++) {
            $source = $classes[$i];
            $destination = $classes[$i + 1];

            PromotionRule::query()->firstOrCreate(
                [
                    'source_class_id' => $source->id,
                    'destination_class_id' => $destination->id,
                    'is_graduation' => false,
                ],
                [
                    'name' => "{$source->name} → {$destination->name}",
                    'name_bn' => trim(($source->name_bn ?: $source->name).' → '.($destination->name_bn ?: $destination->name)),
                    'minimum_gpa' => 1.00,
                    'minimum_percentage' => 33.00,
                    'max_failed_subjects' => 0,
                    'require_all_compulsory_pass' => true,
                    'allow_conditional_promotion' => true,
                    'repeat_on_fail' => true,
                    'require_approved_final_result' => true,
                    'roll_generation_policy' => 'merit_order',
                    'version' => 1,
                    'is_active' => true,
                ]
            );
        }

        $terminalClass = $classes->last();
        if ($terminalClass) {
            PromotionRule::query()->firstOrCreate(
                [
                    'source_class_id' => $terminalClass->id,
                    'is_graduation' => true,
                ],
                [
                    'name' => "{$terminalClass->name} Graduation",
                    'name_bn' => trim(($terminalClass->name_bn ?: $terminalClass->name).' সমাপনী / উত্তীর্ণ'),
                    'destination_class_id' => null,
                    'minimum_gpa' => 1.00,
                    'minimum_percentage' => 33.00,
                    'max_failed_subjects' => 0,
                    'require_all_compulsory_pass' => true,
                    'allow_conditional_promotion' => false,
                    'repeat_on_fail' => true,
                    'require_approved_final_result' => true,
                    'roll_generation_policy' => 'merit_order',
                    'version' => 1,
                    'is_active' => true,
                ]
            );
        }
    }
}
