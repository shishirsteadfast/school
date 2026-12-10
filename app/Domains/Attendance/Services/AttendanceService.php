<?php

namespace App\Domains\Attendance\Services;

use App\Domains\Audit\Services\AuditLogger;
use App\Exceptions\DomainException;
use App\Models\AcademicSession;
use App\Models\AttendanceStatus;
use App\Models\Enrollment;
use App\Models\StaffAttendance;
use App\Models\StaffAttendanceCorrection;
use App\Models\StudentAttendance;
use App\Models\StudentAttendanceCorrection;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Record bulk daily student attendance for a class/section (SRS §11.1).
     *
     * @param  array<int, array{student_id: int, status_code: string, remarks?: string|null}>  $entries
     * @return array<int, StudentAttendance>
     */
    public function markBulkStudentAttendance(
        int $sessionId,
        int $classId,
        ?int $sectionId,
        string $date,
        array $entries,
        User $actor
    ): array {
        $session = AcademicSession::query()->findOrFail($sessionId);
        $targetDate = Carbon::parse($date)->startOfDay();

        if ($targetDate->lt($session->start_date) || $targetDate->gt($session->end_date)) {
            throw new DomainException(__('Attendance date must fall within the selected academic session.'), 'INVALID_ATTENDANCE_DATE', 422);
        }

        if ($targetDate->gt(now()->startOfDay())) {
            throw new DomainException(__('Attendance cannot be recorded for a future date.'), 'FUTURE_ATTENDANCE_DATE', 422);
        }

        $statuses = AttendanceStatus::query()->where('is_active', true)->get()->keyBy('code');

        return DB::transaction(function () use ($sessionId, $classId, $sectionId, $targetDate, $entries, $statuses, $actor): array {
            $saved = [];

            foreach ($entries as $entry) {
                $statusCode = (string) $entry['status_code'];
                $status = $statuses->get($statusCode);
                if (! $status) {
                    throw new DomainException(__('Invalid or inactive attendance status code :code.', ['code' => $statusCode]), 'INVALID_ATTENDANCE_STATUS', 422);
                }

                $enrollment = Enrollment::query()
                    ->where('student_id', (int) $entry['student_id'])
                    ->where('academic_session_id', $sessionId)
                    ->where('school_class_id', $classId)
                    ->when($sectionId !== null, fn ($q) => $q->where('section_id', $sectionId))
                    ->where('status', 'active')
                    ->first();

                if (! $enrollment) {
                    throw new DomainException(__('Student :id has no active enrollment in the target class/section.', ['id' => $entry['student_id']]), 'STUDENT_NOT_ENROLLED', 422);
                }

                $exists = StudentAttendance::query()
                    ->where('student_id', $enrollment->student_id)
                    ->whereDate('attendance_date', $targetDate->toDateString())
                    ->where('academic_session_id', $sessionId)
                    ->exists();

                if ($exists) {
                    throw new DomainException(
                        __('Duplicate attendance prevented for student :id on :date. Use authorized correction instead.', [
                            'id' => $enrollment->student_id,
                            'date' => $targetDate->toDateString(),
                        ]),
                        'DUPLICATE_ATTENDANCE',
                        422
                    );
                }

                $saved[] = StudentAttendance::create([
                    'academic_session_id' => $sessionId,
                    'school_class_id' => $classId,
                    'section_id' => $enrollment->section_id,
                    'enrollment_id' => $enrollment->id,
                    'student_id' => $enrollment->student_id,
                    'attendance_date' => $targetDate->toDateString(),
                    'attendance_status_id' => $status->id,
                    'status_code' => $status->code,
                    'remarks' => $entry['remarks'] ?? null,
                    'marked_by' => $actor->id,
                ]);
            }

            $this->auditLogger->log(
                event: 'attendance.student.bulk_marked',
                actor: $actor,
                newValues: [
                    'academic_session_id' => $sessionId,
                    'school_class_id' => $classId,
                    'section_id' => $sectionId,
                    'date' => $targetDate->toDateString(),
                    'count' => count($saved),
                ],
            );

            return $saved;
        });
    }

    public function correctStudentAttendance(StudentAttendance $attendance, string $newStatusCode, string $reason, ?string $remarks, User $actor): StudentAttendance
    {
        $status = AttendanceStatus::query()->where('code', $newStatusCode)->where('is_active', true)->first();
        if (! $status) {
            throw new DomainException(__('Invalid attendance status code.'), 'INVALID_ATTENDANCE_STATUS', 422);
        }

        return DB::transaction(function () use ($attendance, $status, $reason, $remarks, $actor) {
            $oldCode = $attendance->status_code;

            $attendance->update([
                'attendance_status_id' => $status->id,
                'status_code' => $status->code,
                'remarks' => $remarks ?? $attendance->remarks,
            ]);

            StudentAttendanceCorrection::create([
                'student_attendance_id' => $attendance->id,
                'from_status_code' => $oldCode,
                'to_status_code' => $status->code,
                'reason' => $reason,
                'corrected_by' => $actor->id,
                'created_at' => now(),
            ]);

            $this->auditLogger->log(
                event: 'attendance.student.corrected',
                actor: $actor,
                auditable: $attendance,
                oldValues: ['status_code' => $oldCode],
                newValues: ['status_code' => $status->code],
                reason: $reason,
            );

            return $attendance->fresh(['status', 'corrections', 'student']);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function studentSummary(int $studentId, ?int $sessionId = null, ?int $month = null, ?int $year = null): array
    {
        $records = StudentAttendance::query()
            ->with('status')
            ->where('student_id', $studentId)
            ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
            ->when($month, fn ($q) => $q->whereMonth('attendance_date', $month))
            ->when($year, fn ($q) => $q->whereYear('attendance_date', $year))
            ->get();

        $totalDays = $records->count();
        $countedPresent = $records->filter(fn (StudentAttendance $r) => $r->status?->counts_as_present)->count();
        $breakdown = $records->groupBy('status_code')->map->count()->all();
        $percentage = $totalDays > 0 ? round(($countedPresent / $totalDays) * 100, 2) : 0.0;

        return [
            'student_id' => $studentId,
            'total_days' => $totalDays,
            'counted_present' => $countedPresent,
            'attendance_percentage' => $percentage,
            'breakdown' => $breakdown,
        ];
    }

    /**
     * @param  array<int, array{user_id: int, status_code: string, check_in_time?: string|null, check_out_time?: string|null, remarks?: string|null}>  $entries
     * @return array<int, StaffAttendance>
     */
    public function markStaffAttendance(string $date, array $entries, User $actor): array
    {
        $targetDate = Carbon::parse($date)->startOfDay();
        if ($targetDate->gt(now()->startOfDay())) {
            throw new DomainException(__('Staff attendance cannot be recorded for a future date.'), 'FUTURE_ATTENDANCE_DATE', 422);
        }

        return DB::transaction(function () use ($targetDate, $entries, $actor): array {
            $saved = [];

            foreach ($entries as $entry) {
                $exists = StaffAttendance::query()
                    ->where('user_id', (int) $entry['user_id'])
                    ->whereDate('attendance_date', $targetDate->toDateString())
                    ->exists();

                if ($exists) {
                    throw new DomainException(__('Duplicate staff attendance for date :date.', ['date' => $targetDate->toDateString()]), 'DUPLICATE_ATTENDANCE', 422);
                }

                $saved[] = StaffAttendance::create([
                    'user_id' => (int) $entry['user_id'],
                    'attendance_date' => $targetDate->toDateString(),
                    'status_code' => $entry['status_code'],
                    'check_in_time' => $entry['check_in_time'] ?? null,
                    'check_out_time' => $entry['check_out_time'] ?? null,
                    'remarks' => $entry['remarks'] ?? null,
                    'marked_by' => $actor->id,
                ]);
            }

            $this->auditLogger->log(
                event: 'attendance.staff.marked',
                actor: $actor,
                newValues: ['date' => $targetDate->toDateString(), 'count' => count($saved)],
            );

            return $saved;
        });
    }

    public function correctStaffAttendance(StaffAttendance $attendance, string $newStatusCode, string $reason, User $actor): StaffAttendance
    {
        return DB::transaction(function () use ($attendance, $newStatusCode, $reason, $actor) {
            $oldCode = $attendance->status_code;
            $attendance->update(['status_code' => $newStatusCode]);

            StaffAttendanceCorrection::create([
                'staff_attendance_id' => $attendance->id,
                'from_status_code' => $oldCode,
                'to_status_code' => $newStatusCode,
                'reason' => $reason,
                'corrected_by' => $actor->id,
                'created_at' => now(),
            ]);

            $this->auditLogger->log(
                event: 'attendance.staff.corrected',
                actor: $actor,
                auditable: $attendance,
                oldValues: ['status_code' => $oldCode],
                newValues: ['status_code' => $newStatusCode],
                reason: $reason,
            );

            return $attendance->fresh(['staff', 'corrections']);
        });
    }
}
