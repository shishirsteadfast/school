<?php

namespace Database\Seeders;

use App\Models\AcademicEvent;
use App\Models\AcademicSession;
use App\Models\AttendanceStatus;
use App\Models\RoutinePeriod;
use App\Models\SchoolDay;
use Illuminate\Database\Seeder;

class AttendanceAndRoutineSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = [
            ['present', 'Present', 'উপস্থিত', true, true],
            ['absent', 'Absent', 'অনুপস্থিত', false, false],
            ['late', 'Late', 'বিলম্ব', true, false],
            ['leave', 'Leave', 'ছুটি', false, false],
        ];

        foreach ($statuses as [$code, $name, $nameBn, $countsPresent, $isDefault]) {
            AttendanceStatus::query()->firstOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'name_bn' => $nameBn,
                    'counts_as_present' => $countsPresent,
                    'is_default' => $isDefault,
                    'is_active' => true,
                ]
            );
        }

        $days = [
            [0, 'Sunday', 'রবিবার', true, 1],
            [1, 'Monday', 'সোমবার', true, 2],
            [2, 'Tuesday', 'মঙ্গলবার', true, 3],
            [3, 'Wednesday', 'বুধবার', true, 4],
            [4, 'Thursday', 'বৃহস্পতিবার', true, 5],
            [5, 'Friday', 'শুক্রবার', false, 6],
            [6, 'Saturday', 'শনিবার', false, 7],
        ];

        foreach ($days as [$dow, $name, $nameBn, $working, $order]) {
            SchoolDay::query()->firstOrCreate(
                ['day_of_week' => $dow],
                [
                    'name' => $name,
                    'name_bn' => $nameBn,
                    'is_working_day' => $working,
                    'sort_order' => $order,
                ]
            );
        }

        $periods = [
            [1, '1st Period', '১ম পিরিয়ড', '10:00', '10:45', false],
            [2, '2nd Period', '২য় পিরিয়ড', '10:45', '11:30', false],
            [3, '3rd Period', '৩য় পিরিয়ড', '11:30', '12:15', false],
            [4, 'Tiffin Break', 'টিফিন বিরতি', '12:15', '12:45', true],
            [5, '4th Period', '৪র্থ পিরিয়ড', '12:45', '13:30', false],
            [6, '5th Period', '৫ম পিরিয়ড', '13:30', '14:15', false],
        ];

        foreach ($periods as [$num, $name, $nameBn, $start, $end, $isBreak]) {
            RoutinePeriod::query()->firstOrCreate(
                ['period_number' => $num],
                [
                    'name' => $name,
                    'name_bn' => $nameBn,
                    'start_time' => $start,
                    'end_time' => $end,
                    'is_break' => $isBreak,
                    'is_active' => true,
                ]
            );
        }

        $session = AcademicSession::query()->where('is_current', true)->first();
        if ($session && ! AcademicEvent::query()->exists()) {
            AcademicEvent::create([
                'academic_session_id' => $session->id,
                'title' => 'International Mother Language Day Observance',
                'title_bn' => 'আন্তর্জাতিক মাতৃভাষা দিবস উদযাপন',
                'event_type' => 'event',
                'start_date' => '2026-02-21',
                'end_date' => '2026-02-21',
                'audience' => 'public',
                'is_published' => true,
            ]);
            AcademicEvent::create([
                'academic_session_id' => $session->id,
                'title' => 'Half Yearly Examination Window',
                'title_bn' => 'অর্ধবার্ষিক পরীক্ষার সময়সূচি',
                'event_type' => 'exam',
                'start_date' => '2026-06-15',
                'end_date' => '2026-06-28',
                'audience' => 'public',
                'is_published' => true,
            ]);
        }
    }
}
