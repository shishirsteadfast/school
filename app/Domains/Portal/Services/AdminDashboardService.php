<?php

namespace App\Domains\Portal\Services;

use App\Domains\Audit\Services\AuditLogPresenter;
use App\Models\AcademicEvent;
use App\Models\AcademicSession;
use App\Models\AdmissionApplication;
use App\Models\AttendanceStatus;
use App\Models\AuditLog;
use App\Models\BookIssue;
use App\Models\ContactMessage;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\Invoice;
use App\Models\Notice;
use App\Models\Payment;
use App\Models\RoutineEntry;
use App\Models\SchoolClass;
use App\Models\SchoolDay;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\TeacherProfile;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AdminDashboardService
{
    public function __construct(
        private readonly AuditLogPresenter $auditLogPresenter,
    ) {}

    /**
     * Build permission-scoped operational metrics for administrative dashboard views.
     *
     * @return array<string, mixed>
     */
    public function build(User $user): array
    {
        $now = now();
        $today = $now->toDateString();
        $monthStart = $now->copy()->startOfMonth()->toDateString();
        $prevMonthStart = $now->copy()->subMonthNoOverflow()->startOfMonth()->toDateString();
        $prevMonthEnd = $now->copy()->subMonthNoOverflow()->endOfMonth()->toDateString();

        $canFinance = $user->canAny(['reports.view', 'invoices.create', 'payments.collect', 'payments.view', 'invoices.view']);
        $canAttendance = $user->canAny(['attendance.view', 'reports.view']);
        $canAdmissions = $user->canAny(['admissions.view', 'reports.view']);
        $canStudents = $user->canAny(['students.view', 'reports.view', 'attendance.view', 'admissions.view']);
        $canAudit = $user->can('audit_logs.view');

        $currentSession = AcademicSession::query()
            ->where('is_current', true)
            ->first(['id', 'name', 'name_bn', 'start_date', 'end_date']);

        $schoolDay = SchoolDay::query()
            ->where('day_of_week', $now->dayOfWeek)
            ->first(['id', 'day_of_week', 'name', 'name_bn', 'is_working_day']);

        $activeStudents = Student::query()->where('status', 'active')->count();
        $activeTeacherProfiles = TeacherProfile::query()->where('is_active', true)->count();

        $attendancePayload = $canAttendance
            ? $this->buildAttendancePayload($today, $activeStudents, $currentSession, $schoolDay)
            : $this->emptyAttendancePayload($activeStudents);

        $financePayload = $canFinance
            ? $this->buildFinancePayload($today, $monthStart, $prevMonthStart, $prevMonthEnd)
            : $this->emptyFinancePayload();

        $pendingAdmissionsSubmitted = $canAdmissions
            ? AdmissionApplication::query()->where('status', 'submitted')->count()
            : 0;
        $pendingAdmissionsUnderReview = $canAdmissions
            ? AdmissionApplication::query()->where('status', 'under_review')->count()
            : 0;
        $pendingAdmissions = $pendingAdmissionsSubmitted + $pendingAdmissionsUnderReview;
        $approvedAdmissionsMonth = $canAdmissions
            ? AdmissionApplication::query()
                ->where('status', 'approved')
                ->whereDate('approved_at', '>=', $monthStart)
                ->count()
            : 0;

        $classBreakdown = $canStudents || $canAttendance
            ? $this->buildClassBreakdown($today, $currentSession, $canAttendance)
            : [];

        $recentLogs = $canAudit
            ? AuditLog::query()
                ->with('actor:id,name,name_bn')
                ->orderByDesc('id')
                ->limit(8)
                ->get(['id', 'event', 'actor_id', 'auditable_type', 'auditable_id', 'new_values', 'old_values', 'reason', 'created_at'])
            : collect();

        $upcomingEvents = AcademicEvent::query()
            ->where('is_published', true)
            ->whereRaw('COALESCE(end_date, start_date) >= ?', [$today])
            ->orderBy('start_date')
            ->limit(5)
            ->get(['id', 'title', 'title_bn', 'event_type', 'start_date', 'end_date'])
            ->map(fn (AcademicEvent $e): array => [
                'id' => $e->id,
                'title' => $e->title,
                'title_bn' => $e->title_bn,
                'event_type' => $e->event_type,
                'start_date' => $e->start_date?->toDateString(),
                'end_date' => $e->end_date?->toDateString(),
            ])
            ->all();

        $upcomingExams = Exam::query()
            ->with('schoolClass:id,name,name_bn')
            ->when($currentSession !== null, fn ($q) => $q->where('academic_session_id', $currentSession->id))
            ->where('status', '!=', 'archived')
            ->orderByRaw('CASE WHEN start_date IS NULL THEN 1 ELSE 0 END, start_date ASC, id DESC')
            ->limit(4)
            ->get(['id', 'school_class_id', 'name', 'name_bn', 'start_date', 'end_date', 'status'])
            ->map(fn (Exam $exam): array => [
                'id' => $exam->id,
                'name' => $exam->name,
                'name_bn' => $exam->name_bn,
                'status' => $exam->status,
                'start_date' => $exam->start_date?->toDateString(),
                'end_date' => $exam->end_date?->toDateString(),
                'school_class' => $exam->schoolClass ? [
                    'id' => $exam->schoolClass->id,
                    'name' => $exam->schoolClass->name,
                    'name_bn' => $exam->schoolClass->name_bn,
                ] : null,
            ])
            ->all();

        $operationalAlerts = [
            'marks_pending_verification' => ExamSubject::query()->where('marks_status', 'submitted')->count(),
            'active_exams_count' => Exam::query()->whereIn('status', ['draft', 'calculated', 'approved'])->count(),
            'issued_library_books' => BookIssue::query()->where('status', 'issued')->count(),
            'overdue_library_books' => BookIssue::query()
                ->where('status', 'issued')
                ->whereDate('due_date', '<', $today)
                ->count(),
            'unread_contact_messages' => ContactMessage::query()->where('status', 'new')->count(),
        ];

        $teacherCount = $canAttendance
            ? $attendancePayload['teacher_attendance']['total']
            : $activeTeacherProfiles;

        return [
            'today_date' => $today,
            'school_day' => $schoolDay ? [
                'day_of_week' => $schoolDay->day_of_week,
                'name' => $schoolDay->name,
                'name_bn' => $schoolDay->name_bn,
                'is_working_day' => (bool) $schoolDay->is_working_day,
            ] : [
                'day_of_week' => $now->dayOfWeek,
                'name' => $now->format('l'),
                'name_bn' => null,
                'is_working_day' => ! in_array($now->dayOfWeek, [5, 6], true),
            ],
            'capabilities' => [
                'can_view_attendance' => $canAttendance,
                'can_view_finance' => $canFinance,
                'can_view_admissions' => $canAdmissions,
                'can_view_students' => $canStudents,
                'can_view_audit' => $canAudit,
            ],
            'current_session' => $currentSession ? [
                'id' => $currentSession->id,
                'name' => $currentSession->name,
                'name_bn' => $currentSession->name_bn,
            ] : null,
            'active_students' => $activeStudents,
            'pending_admissions' => $pendingAdmissions,
            'admissions_breakdown' => [
                'submitted' => $pendingAdmissionsSubmitted,
                'under_review' => $pendingAdmissionsUnderReview,
                'approved_this_month' => $approvedAdmissionsMonth,
            ],
            'active_teachers' => $teacherCount > 0 ? $teacherCount : $activeTeacherProfiles,
            'today_attendance' => $attendancePayload['today_attendance'],
            'recent_absentees' => $attendancePayload['recent_absentees'],
            'teacher_attendance' => $attendancePayload['teacher_attendance'],
            'other_staff_attendance' => $attendancePayload['other_staff_attendance'],
            'class_breakdown' => $classBreakdown,
            'month_fee_collected' => $financePayload['month_fee_collected'],
            'total_outstanding_due' => $financePayload['total_outstanding_due'],
            'finance' => $financePayload['finance'],
            'monthly_collection_series' => $financePayload['monthly_collection_series'],
            'published_notices' => Notice::query()->where('is_published', true)->count(),
            'upcoming_events' => $upcomingEvents,
            'upcoming_exams' => $upcomingExams,
            'operational_alerts' => $operationalAlerts,
            'recent_activities' => $this->auditLogPresenter->presentDashboardItems($recentLogs),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildAttendancePayload(
        string $today,
        int $activeStudents,
        ?AcademicSession $currentSession,
        ?SchoolDay $schoolDay,
    ): array {
        $studentStats = StudentAttendance::query()
            ->leftJoin('attendance_statuses', 'attendance_statuses.id', '=', 'student_attendances.attendance_status_id')
            ->whereDate('attendance_date', $today)
            ->selectRaw("
                COUNT(*) as total,
                COALESCE(SUM(CASE WHEN COALESCE(attendance_statuses.counts_as_present, 0) = 1 THEN 1 ELSE 0 END), 0) as present,
                COALESCE(SUM(CASE WHEN student_attendances.status_code = 'present' THEN 1 ELSE 0 END), 0) as present_only,
                COALESCE(SUM(CASE WHEN student_attendances.status_code = 'late' THEN 1 ELSE 0 END), 0) as late_count,
                COALESCE(SUM(CASE WHEN student_attendances.status_code = 'absent' THEN 1 ELSE 0 END), 0) as absent_count,
                COALESCE(SUM(CASE WHEN student_attendances.status_code = 'leave' THEN 1 ELSE 0 END), 0) as leave_count
            ")
            ->first();

        $markedTotal = (int) ($studentStats?->total ?? 0);
        $presentEffective = (int) ($studentStats?->present ?? 0);
        $presentOnly = (int) ($studentStats?->present_only ?? 0);
        $lateCount = (int) ($studentStats?->late_count ?? 0);
        $absentCount = (int) ($studentStats?->absent_count ?? 0);
        $leaveCount = (int) ($studentStats?->leave_count ?? 0);
        $unmarkedStudents = max(0, $activeStudents - $markedTotal);

        $recentAbsentees = StudentAttendance::query()
            ->join('students', 'students.id', '=', 'student_attendances.student_id')
            ->leftJoin('school_classes', 'school_classes.id', '=', 'student_attendances.school_class_id')
            ->leftJoin('sections', 'sections.id', '=', 'student_attendances.section_id')
            ->whereDate('student_attendances.attendance_date', $today)
            ->whereIn('student_attendances.status_code', ['absent', 'leave'])
            ->orderByRaw("CASE WHEN student_attendances.status_code = 'absent' THEN 0 ELSE 1 END")
            ->orderBy('school_classes.sequence')
            ->orderBy('students.name')
            ->limit(10)
            ->get([
                'student_attendances.id',
                'student_attendances.student_id',
                'student_attendances.status_code',
                'student_attendances.remarks',
                'students.student_id_code',
                'students.name as student_name',
                'students.name_bn as student_name_bn',
                'school_classes.name as class_name',
                'school_classes.name_bn as class_name_bn',
                'sections.name as section_name',
                'sections.name_bn as section_name_bn',
            ])
            ->map(fn ($row): array => [
                'id' => (int) $row->id,
                'student_id' => (int) $row->student_id,
                'student_id_code' => $row->student_id_code,
                'name' => $row->student_name,
                'name_bn' => $row->student_name_bn,
                'class_name' => $row->class_name,
                'class_name_bn' => $row->class_name_bn,
                'section_name' => $row->section_name,
                'section_name_bn' => $row->section_name_bn,
                'status_code' => $row->status_code,
                'remarks' => $row->remarks,
            ])
            ->all();

        $statusCountsPresentMap = AttendanceStatus::query()
            ->pluck('counts_as_present', 'code')
            ->map(fn ($v): bool => (bool) $v)
            ->all();

        $teachers = User::query()
            ->with('teacherProfile:id,user_id,employee_code,designation,designation_bn,is_active,display_order')
            ->where('is_active', true)
            ->where(function ($q): void {
                $q->whereHas('roles', fn ($r) => $r->where('name', 'Teacher'))
                    ->orWhereHas('teacherProfile', fn ($p) => $p->where('is_active', true));
            })
            ->orderBy('name')
            ->get(['id', 'name', 'name_bn', 'phone']);

        $teacherIds = $teachers->pluck('id')->all();

        $todayStaffRecords = $teacherIds !== []
            ? StaffAttendance::query()
                ->whereDate('attendance_date', $today)
                ->whereIn('user_id', $teacherIds)
                ->get(['id', 'user_id', 'status_code', 'check_in_time', 'check_out_time', 'remarks'])
                ->keyBy('user_id')
            : collect();

        $teacherPeriodCounts = [];
        if ($teacherIds !== [] && $schoolDay !== null) {
            $teacherPeriodCounts = RoutineEntry::query()
                ->join('class_routines', 'class_routines.id', '=', 'routine_entries.class_routine_id')
                ->where('routine_entries.school_day_id', $schoolDay->id)
                ->where('class_routines.is_active', true)
                ->where('class_routines.is_published', true)
                ->when($currentSession !== null, fn ($q) => $q->where('class_routines.academic_session_id', $currentSession->id))
                ->whereIn('routine_entries.teacher_id', $teacherIds)
                ->selectRaw('routine_entries.teacher_id, COUNT(*) as period_count')
                ->groupBy('routine_entries.teacher_id')
                ->pluck('period_count', 'routine_entries.teacher_id')
                ->map(fn ($c): int => (int) $c)
                ->all();
        }

        $notArrivedList = [];
        $arrivedList = [];
        $teacherPresent = 0;
        $teacherLate = 0;
        $teacherAbsent = 0;
        $teacherLeave = 0;
        $teacherUnmarked = 0;

        foreach ($teachers as $teacher) {
            /** @var StaffAttendance|null $record */
            $record = $todayStaffRecords->get($teacher->id);
            $profile = $teacher->teacherProfile;
            $periodsToday = $teacherPeriodCounts[$teacher->id] ?? 0;

            $baseItem = [
                'id' => $teacher->id,
                'name' => $teacher->name,
                'name_bn' => $teacher->name_bn,
                'phone' => $teacher->phone,
                'employee_code' => $profile?->employee_code,
                'designation' => $profile?->designation,
                'designation_bn' => $profile?->designation_bn,
                'scheduled_periods_today' => $periodsToday,
            ];

            if ($record === null) {
                $teacherUnmarked++;
                $notArrivedList[] = [
                    ...$baseItem,
                    'status' => 'unmarked',
                    'check_in_time' => null,
                    'remarks' => null,
                ];

                continue;
            }

            $code = strtolower((string) $record->status_code);
            $countsPresent = $statusCountsPresentMap[$code] ?? in_array($code, ['present', 'late'], true);

            if ($countsPresent) {
                if ($code === 'late') {
                    $teacherLate++;
                } else {
                    $teacherPresent++;
                }

                $arrivedList[] = [
                    ...$baseItem,
                    'status' => $code,
                    'check_in_time' => $record->check_in_time ? substr((string) $record->check_in_time, 0, 5) : null,
                    'remarks' => $record->remarks,
                ];
            } else {
                if ($code === 'leave') {
                    $teacherLeave++;
                } else {
                    $teacherAbsent++;
                }

                $notArrivedList[] = [
                    ...$baseItem,
                    'status' => $code === 'leave' ? 'leave' : 'absent',
                    'check_in_time' => null,
                    'remarks' => $record->remarks,
                ];
            }
        }

        usort($notArrivedList, static function (array $a, array $b): int {
            $order = ['absent' => 0, 'unmarked' => 1, 'leave' => 2];
            $cmp = ($order[$a['status']] ?? 9) <=> ($order[$b['status']] ?? 9);

            return $cmp !== 0 ? $cmp : ($b['scheduled_periods_today'] <=> $a['scheduled_periods_today']);
        });

        // Non-teaching staff summary (Admin, Accountant, Office Staff)
        $otherStaffIds = User::query()
            ->where('is_active', true)
            ->when($teacherIds !== [], fn ($q) => $q->whereNotIn('id', $teacherIds))
            ->whereHas('roles', fn ($q) => $q->whereNotIn('name', ['Student', 'Parent / Guardian', 'Teacher']))
            ->pluck('id')
            ->all();

        $otherStaffArrived = 0;
        if ($otherStaffIds !== []) {
            $otherRecords = StaffAttendance::query()
                ->whereDate('attendance_date', $today)
                ->whereIn('user_id', $otherStaffIds)
                ->get(['status_code']);

            foreach ($otherRecords as $rec) {
                $code = strtolower((string) $rec->status_code);
                if ($statusCountsPresentMap[$code] ?? in_array($code, ['present', 'late'], true)) {
                    $otherStaffArrived++;
                }
            }
        }

        return [
            'today_attendance' => [
                'present' => $presentEffective,
                'total' => $markedTotal,
                'active_students' => $activeStudents,
                'present_only' => $presentOnly,
                'late' => $lateCount,
                'absent' => $absentCount,
                'leave' => $leaveCount,
                'unmarked' => $unmarkedStudents,
                'attendance_rate' => $markedTotal > 0 ? round(($presentEffective / $markedTotal) * 100, 1) : null,
                'coverage_rate' => $activeStudents > 0 ? round(($markedTotal / $activeStudents) * 100, 1) : 0.0,
            ],
            'recent_absentees' => $recentAbsentees,
            'teacher_attendance' => [
                'total' => $teachers->count(),
                'arrived' => $teacherPresent + $teacherLate,
                'present' => $teacherPresent,
                'late' => $teacherLate,
                'absent' => $teacherAbsent,
                'leave' => $teacherLeave,
                'unmarked' => $teacherUnmarked,
                'not_arrived_count' => count($notArrivedList),
                'not_arrived_list' => $notArrivedList,
                'arrived_list' => $arrivedList,
            ],
            'other_staff_attendance' => [
                'total' => count($otherStaffIds),
                'arrived' => $otherStaffArrived,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyAttendancePayload(int $activeStudents): array
    {
        return [
            'today_attendance' => [
                'present' => 0,
                'total' => 0,
                'active_students' => $activeStudents,
                'present_only' => 0,
                'late' => 0,
                'absent' => 0,
                'leave' => 0,
                'unmarked' => $activeStudents,
                'attendance_rate' => null,
                'coverage_rate' => 0.0,
            ],
            'recent_absentees' => [],
            'teacher_attendance' => [
                'total' => 0,
                'arrived' => 0,
                'present' => 0,
                'late' => 0,
                'absent' => 0,
                'leave' => 0,
                'unmarked' => 0,
                'not_arrived_count' => 0,
                'not_arrived_list' => [],
                'arrived_list' => [],
            ],
            'other_staff_attendance' => [
                'total' => 0,
                'arrived' => 0,
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildClassBreakdown(string $today, ?AcademicSession $currentSession, bool $canAttendance): array
    {
        $classes = SchoolClass::query()
            ->where('is_active', true)
            ->orderBy('sequence')
            ->get(['id', 'name', 'name_bn', 'code', 'sequence', 'capacity']);

        $enrollmentCounts = Enrollment::query()
            ->where('status', 'active')
            ->when($currentSession !== null, fn ($q) => $q->where('academic_session_id', $currentSession->id))
            ->selectRaw('school_class_id, COUNT(*) as enrolled_count')
            ->groupBy('school_class_id')
            ->pluck('enrolled_count', 'school_class_id');

        $attendanceByClass = $canAttendance
            ? StudentAttendance::query()
                ->leftJoin('attendance_statuses', 'attendance_statuses.id', '=', 'student_attendances.attendance_status_id')
                ->whereDate('attendance_date', $today)
                ->selectRaw("
                    school_class_id,
                    COUNT(*) as marked_count,
                    COALESCE(SUM(CASE WHEN COALESCE(attendance_statuses.counts_as_present, 0) = 1 THEN 1 ELSE 0 END), 0) as present_count,
                    COALESCE(SUM(CASE WHEN student_attendances.status_code = 'late' THEN 1 ELSE 0 END), 0) as late_count,
                    COALESCE(SUM(CASE WHEN student_attendances.status_code = 'absent' THEN 1 ELSE 0 END), 0) as absent_count,
                    COALESCE(SUM(CASE WHEN student_attendances.status_code = 'leave' THEN 1 ELSE 0 END), 0) as leave_count
                ")
                ->groupBy('school_class_id')
                ->get()
                ->keyBy('school_class_id')
            : collect();

        return $classes->map(function (SchoolClass $class) use ($enrollmentCounts, $attendanceByClass): array {
            $enrolled = (int) ($enrollmentCounts[$class->id] ?? 0);
            $att = $attendanceByClass->get($class->id);
            $marked = (int) ($att?->marked_count ?? 0);
            $present = (int) ($att?->present_count ?? 0);
            $late = (int) ($att?->late_count ?? 0);
            $absent = (int) ($att?->absent_count ?? 0);
            $leave = (int) ($att?->leave_count ?? 0);

            return [
                'id' => $class->id,
                'name' => $class->name,
                'name_bn' => $class->name_bn,
                'code' => $class->code,
                'capacity' => $class->capacity,
                'enrolled' => $enrolled,
                'marked' => $marked,
                'present' => $present,
                'late' => $late,
                'absent' => $absent,
                'leave' => $leave,
                'unmarked' => max(0, $enrolled - $marked),
                'attendance_rate' => $marked > 0 ? round(($present / $marked) * 100, 1) : null,
            ];
        })->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function buildFinancePayload(
        string $today,
        string $monthStart,
        string $prevMonthStart,
        string $prevMonthEnd,
    ): array {
        $todayStats = Payment::query()
            ->where('status', 'completed')
            ->whereDate('paid_at', $today)
            ->selectRaw('COALESCE(SUM(amount), 0) as total, COUNT(*) as count')
            ->first();

        $monthStats = Payment::query()
            ->where('status', 'completed')
            ->whereDate('paid_at', '>=', $monthStart)
            ->selectRaw('COALESCE(SUM(amount), 0) as total, COUNT(*) as count')
            ->first();

        $prevMonthTotal = (float) Payment::query()
            ->where('status', 'completed')
            ->whereDate('paid_at', '>=', $prevMonthStart)
            ->whereDate('paid_at', '<=', $prevMonthEnd)
            ->sum('amount');

        $monthInvoiceStats = Invoice::query()
            ->where('status', '!=', 'cancelled')
            ->whereDate('issue_date', '>=', $monthStart)
            ->selectRaw('COALESCE(SUM(total_payable), 0) as billed_total, COALESCE(SUM(discount_total), 0) as discount_total')
            ->first();

        $openDueStats = Invoice::query()
            ->whereIn('status', ['issued', 'partially_paid', 'overdue'])
            ->where('balance_due', '>', 0)
            ->selectRaw('COALESCE(SUM(balance_due), 0) as total_due, COUNT(*) as invoice_count')
            ->first();

        $overdueStats = Invoice::query()
            ->whereIn('status', ['issued', 'partially_paid', 'overdue'])
            ->where('balance_due', '>', 0)
            ->where(function ($q) use ($today): void {
                $q->where('status', 'overdue')
                    ->orWhere(function ($sub) use ($today): void {
                        $sub->whereNotNull('due_date')->whereDate('due_date', '<', $today);
                    });
            })
            ->selectRaw('COALESCE(SUM(balance_due), 0) as overdue_due, COUNT(*) as overdue_count')
            ->first();

        $seriesStart = Carbon::parse($today)->subMonthsNoOverflow(5)->startOfMonth();
        $rawSeries = Payment::query()
            ->where('status', 'completed')
            ->whereDate('paid_at', '>=', $seriesStart->toDateString())
            ->selectRaw("DATE_FORMAT(paid_at, '%Y-%m') as month, COALESCE(SUM(amount), 0) as total, COUNT(*) as count")
            ->groupBy(DB::raw("DATE_FORMAT(paid_at, '%Y-%m')"))
            ->orderBy('month')
            ->get()
            ->keyBy('month');

        $monthlySeries = [];
        for ($i = 0; $i < 6; $i++) {
            $monthKey = $seriesStart->copy()->addMonthsNoOverflow($i)->format('Y-m');
            $hit = $rawSeries->get($monthKey);
            $monthlySeries[] = [
                'month' => $monthKey,
                'total' => number_format((float) ($hit?->total ?? 0), 2, '.', ''),
                'count' => (int) ($hit?->count ?? 0),
            ];
        }

        $recentPayments = Payment::query()
            ->with([
                'student:id,student_id_code,name,name_bn',
                'paymentMethod:id,name,name_bn',
                'receipt:id,payment_id,receipt_number',
            ])
            ->where('status', 'completed')
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get(['id', 'payment_reference', 'student_id', 'payment_method_id', 'amount', 'paid_at'])
            ->map(fn (Payment $p): array => [
                'id' => $p->id,
                'payment_reference' => $p->payment_reference,
                'amount' => number_format((float) $p->amount, 2, '.', ''),
                'paid_at' => $p->paid_at?->toIso8601String(),
                'student' => $p->student ? [
                    'id' => $p->student->id,
                    'student_id_code' => $p->student->student_id_code,
                    'name' => $p->student->name,
                    'name_bn' => $p->student->name_bn,
                ] : null,
                'payment_method' => $p->paymentMethod ? [
                    'name' => $p->paymentMethod->name,
                    'name_bn' => $p->paymentMethod->name_bn,
                ] : null,
                'receipt' => $p->receipt ? [
                    'id' => $p->receipt->id,
                    'receipt_number' => $p->receipt->receipt_number,
                ] : null,
            ])
            ->all();

        $topDueInvoices = Invoice::query()
            ->with('student:id,student_id_code,name,name_bn')
            ->whereIn('status', ['issued', 'partially_paid', 'overdue'])
            ->where('balance_due', '>', 0)
            ->orderByRaw("CASE WHEN status = 'overdue' OR (due_date IS NOT NULL AND DATE(due_date) < ?) THEN 0 ELSE 1 END", [$today])
            ->orderByDesc('balance_due')
            ->limit(5)
            ->get(['id', 'invoice_number', 'student_id', 'balance_due', 'total_payable', 'due_date', 'status'])
            ->map(function (Invoice $inv) use ($today): array {
                $isOverdue = $inv->status === 'overdue' || ($inv->due_date !== null && $inv->due_date->toDateString() < $today);

                return [
                    'id' => $inv->id,
                    'invoice_number' => $inv->invoice_number,
                    'balance_due' => number_format((float) $inv->balance_due, 2, '.', ''),
                    'total_payable' => number_format((float) $inv->total_payable, 2, '.', ''),
                    'due_date' => $inv->due_date?->toDateString(),
                    'status' => $inv->status,
                    'is_overdue' => $isOverdue,
                    'student' => $inv->student ? [
                        'id' => $inv->student->id,
                        'student_id_code' => $inv->student->student_id_code,
                        'name' => $inv->student->name,
                        'name_bn' => $inv->student->name_bn,
                    ] : null,
                ];
            })
            ->all();

        $monthCollectedFloat = (float) ($monthStats?->total ?? 0);
        $outstandingFloat = (float) ($openDueStats?->total_due ?? 0);
        $monthBilledFloat = (float) ($monthInvoiceStats?->billed_total ?? 0);
        $momDelta = $prevMonthTotal > 0
            ? round((($monthCollectedFloat - $prevMonthTotal) / $prevMonthTotal) * 100, 1)
            : null;

        return [
            'month_fee_collected' => number_format($monthCollectedFloat, 2, '.', ''),
            'total_outstanding_due' => number_format($outstandingFloat, 2, '.', ''),
            'monthly_collection_series' => $monthlySeries,
            'finance' => [
                'today_collected' => number_format((float) ($todayStats?->total ?? 0), 2, '.', ''),
                'today_payment_count' => (int) ($todayStats?->count ?? 0),
                'month_collected' => number_format($monthCollectedFloat, 2, '.', ''),
                'month_payment_count' => (int) ($monthStats?->count ?? 0),
                'prev_month_collected' => number_format($prevMonthTotal, 2, '.', ''),
                'mom_change_pct' => $momDelta,
                'month_billed_total' => number_format($monthBilledFloat, 2, '.', ''),
                'month_discount_total' => number_format((float) ($monthInvoiceStats?->discount_total ?? 0), 2, '.', ''),
                'total_outstanding_due' => number_format($outstandingFloat, 2, '.', ''),
                'open_invoice_count' => (int) ($openDueStats?->invoice_count ?? 0),
                'overdue_due_amount' => number_format((float) ($overdueStats?->overdue_due ?? 0), 2, '.', ''),
                'overdue_invoice_count' => (int) ($overdueStats?->overdue_count ?? 0),
                'recent_payments' => $recentPayments,
                'top_due_invoices' => $topDueInvoices,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyFinancePayload(): array
    {
        return [
            'month_fee_collected' => '0.00',
            'total_outstanding_due' => '0.00',
            'monthly_collection_series' => [],
            'finance' => null,
        ];
    }
}
