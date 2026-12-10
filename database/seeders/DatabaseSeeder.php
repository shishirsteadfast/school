<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleAndPermissionSeeder::class,
            SchoolSettingsSeeder::class,
            AcademicBaselineSeeder::class,
            StaffAndDemoUsersSeeder::class,
            StudentAndAdmissionSeeder::class,
            FeeAndAccountingSeeder::class,
            AttendanceAndRoutineSeeder::class,
            ExamAndResultSeeder::class,
            PromotionRuleSeeder::class,
            ContentSeeder::class,
            AdditionalModulesSeeder::class,
        ]);
    }
}
