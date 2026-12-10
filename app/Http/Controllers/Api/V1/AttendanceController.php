<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Attendance\Services\AttendanceService;
use App\Http\Controllers\Controller;
use App\Models\AttendanceStatus;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AttendanceService $attendanceService,
    ) {}

    public function statuses(): JsonResponse
    {
        return $this->success(AttendanceStatus::query()->orderBy('id')->get());
    }

    public function storeStatus(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32', 'unique:attendance_statuses,code'],
            'name' => ['required', 'string', 'max:64'],
            'name_bn' => ['nullable', 'string', 'max:64'],
            'counts_as_present' => ['sometimes', 'boolean'],
        ]);

        $status = AttendanceStatus::create([
            'code' => strtolower(trim($validated['code'])),
            'name' => $validated['name'],
            'name_bn' => $validated['name_bn'] ?? null,
            'counts_as_present' => (bool) ($validated['counts_as_present'] ?? false),
            'is_active' => true,
        ]);

        return $this->success($status, __('Attendance status created.'), 201);
    }

    public function studentIndex(Request $request): JsonResponse
    {
        $rows = StudentAttendance::query()
            ->with(['student:id,student_id_code,name,name_bn', 'status', 'corrections.correctedBy:id,name'])
            ->when($request->query('academic_session_id'), fn ($q, $id) => $q->where('academic_session_id', (int) $id))
            ->when($request->query('school_class_id'), fn ($q, $id) => $q->where('school_class_id', (int) $id))
            ->when($request->query('section_id'), fn ($q, $id) => $q->where('section_id', (int) $id))
            ->when($request->query('attendance_date'), fn ($q, $date) => $q->whereDate('attendance_date', (string) $date))
            ->when($request->query('student_id'), fn ($q, $id) => $q->where('student_id', (int) $id))
            ->orderByDesc('attendance_date')
            ->paginate(min((int) $request->query('per_page', 30), 100));

        return $this->success($rows);
    }

    public function markStudents(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'academic_session_id' => ['required', 'integer', 'exists:academic_sessions,id'],
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'attendance_date' => ['required', 'date'],
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.student_id' => ['required', 'integer', 'exists:students,id'],
            'entries.*.status_code' => ['required', 'string', 'max:32'],
            'entries.*.remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $saved = $this->attendanceService->markBulkStudentAttendance(
            sessionId: (int) $validated['academic_session_id'],
            classId: (int) $validated['school_class_id'],
            sectionId: isset($validated['section_id']) ? (int) $validated['section_id'] : null,
            date: $validated['attendance_date'],
            entries: $validated['entries'],
            actor: $request->user(),
        );

        return $this->success([
            'marked_count' => count($saved),
            'records' => $saved,
        ], __('Student attendance recorded.'), 201);
    }

    public function correctStudent(Request $request, StudentAttendance $studentAttendance): JsonResponse
    {
        $validated = $request->validate([
            'status_code' => ['required', 'string', 'max:32'],
            'reason' => ['required', 'string', 'max:500'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $updated = $this->attendanceService->correctStudentAttendance(
            attendance: $studentAttendance,
            newStatusCode: $validated['status_code'],
            reason: $validated['reason'],
            remarks: $validated['remarks'] ?? null,
            actor: $request->user(),
        );

        return $this->success($updated, __('Student attendance corrected.'));
    }

    public function studentSummary(Request $request, Student $student): JsonResponse
    {
        $this->authorize('view', $student);

        $summary = $this->attendanceService->studentSummary(
            studentId: $student->id,
            sessionId: $request->query('academic_session_id') ? (int) $request->query('academic_session_id') : null,
            month: $request->query('month') ? (int) $request->query('month') : null,
            year: $request->query('year') ? (int) $request->query('year') : null,
        );

        return $this->success($summary);
    }

    public function staffIndex(Request $request): JsonResponse
    {
        $rows = StaffAttendance::query()
            ->with(['staff:id,name,name_bn,phone', 'corrections'])
            ->when($request->query('attendance_date'), fn ($q, $d) => $q->whereDate('attendance_date', (string) $d))
            ->when($request->query('month'), fn ($q, $m) => $q->whereMonth('attendance_date', (int) $m))
            ->when($request->query('year'), fn ($q, $y) => $q->whereYear('attendance_date', (int) $y))
            ->orderByDesc('attendance_date')
            ->paginate(min((int) $request->query('per_page', 30), 100));

        return $this->success($rows);
    }

    public function markStaff(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'attendance_date' => ['required', 'date'],
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.user_id' => ['required', 'integer', 'exists:users,id'],
            'entries.*.status_code' => ['required', 'string', 'max:32'],
            'entries.*.check_in_time' => ['nullable', 'date_format:H:i'],
            'entries.*.check_out_time' => ['nullable', 'date_format:H:i'],
            'entries.*.remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $saved = $this->attendanceService->markStaffAttendance(
            date: $validated['attendance_date'],
            entries: $validated['entries'],
            actor: $request->user(),
        );

        return $this->success([
            'marked_count' => count($saved),
            'records' => $saved,
        ], __('Staff attendance recorded.'), 201);
    }

    public function correctStaff(Request $request, StaffAttendance $staffAttendance): JsonResponse
    {
        $validated = $request->validate([
            'status_code' => ['required', 'string', 'max:32'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        return $this->success(
            $this->attendanceService->correctStaffAttendance($staffAttendance, $validated['status_code'], $validated['reason'], $request->user()),
            __('Staff attendance corrected.')
        );
    }
}
