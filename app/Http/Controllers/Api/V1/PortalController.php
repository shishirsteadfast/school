<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Portal\Services\AdminDashboardService;
use App\Http\Controllers\Controller;
use App\Models\ClassRoutine;
use App\Models\Enrollment;
use App\Models\ExamStudentResult;
use App\Models\ExamSubject;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Notice;
use App\Models\Payment;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\TeacherAssignment;
use App\Models\TeacherProfile;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PortalController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AdminDashboardService $adminDashboardService,
    ) {}

    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();

        $audiences = ['all'];
        if ($user->hasRole('Teacher')) {
            $audiences[] = 'teachers';
        }
        if ($user->hasRole('Student')) {
            $audiences[] = 'students';
        }
        if ($user->hasRole('Parent / Guardian')) {
            $audiences[] = 'guardians';
        }
        if ($user->can('notices.manage')) {
            $audiences = ['all', 'public', 'teachers', 'students', 'guardians'];
        }

        $notices = Notice::query()
            ->where('is_published', true)
            ->whereIn('audience', $audiences)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get(['id', 'title', 'title_bn', 'body', 'body_bn', 'category', 'audience', 'published_at']);

        $adminMetrics = null;
        if ($user->canAny(['reports.view', 'admissions.view', 'invoices.create', 'payments.collect', 'settings.manage'])) {
            $adminMetrics = $this->adminDashboardService->build($user);
        }

        $isStudent = Student::query()->where('user_id', $user->id)->exists();
        $isGuardian = Guardian::query()->where('user_id', $user->id)->exists();
        $isTeacher = TeacherProfile::query()->where('user_id', $user->id)->exists() || $user->hasRole('Teacher');

        return $this->success([
            'roles' => $user->getRoleNames(),
            'portals' => [
                'teacher' => $isTeacher,
                'student' => $isStudent,
                'guardian' => $isGuardian,
            ],
            'notices' => $notices,
            'admin_metrics' => $adminMetrics,
        ]);
    }

    /**
     * Strictly scoped Teacher Portal payload (SRS §15).
     */
    public function teacher(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->hasRole('Teacher') || $user->can('marks.enter') || $user->can('attendance.manage'), 403);

        $profile = TeacherProfile::query()->where('user_id', $user->id)->first();

        $assignments = TeacherAssignment::query()
            ->with(['academicSession:id,name,name_bn,is_current', 'schoolClass:id,name,name_bn', 'section:id,name,name_bn', 'subject:id,name,name_bn,code'])
            ->where('teacher_id', $user->id)
            ->where('is_active', true)
            ->get();

        $assignedClassIds = $assignments->pluck('school_class_id')->unique()->values();
        $assignedSubjectIds = $assignments->pluck('subject_id')->filter()->unique()->values();

        $routines = ClassRoutine::query()
            ->with(['schoolClass:id,name,name_bn', 'section:id,name,name_bn', 'entries' => function ($q) use ($user): void {
                $q->where('teacher_id', $user->id)->with(['day', 'period', 'subject:id,name,name_bn']);
            }])
            ->where('is_published', true)
            ->where('is_active', true)
            ->whereHas('entries', fn ($q) => $q->where('teacher_id', $user->id))
            ->get();

        $pendingExamSubjects = $assignedClassIds->isEmpty()
            ? collect()
            : ExamSubject::query()
                ->with(['exam:id,name,name_bn,school_class_id,status', 'exam.schoolClass:id,name,name_bn', 'subject:id,name,name_bn'])
                ->whereHas('exam', fn ($q) => $q->whereIn('school_class_id', $assignedClassIds))
                ->when($assignedSubjectIds->isNotEmpty(), fn ($q) => $q->whereIn('subject_id', $assignedSubjectIds))
                ->orderByDesc('id')
                ->limit(20)
                ->get();

        $notices = Notice::query()
            ->where('is_published', true)
            ->whereIn('audience', ['all', 'teachers'])
            ->orderByDesc('published_at')
            ->limit(10)
            ->get(['id', 'title', 'title_bn', 'body', 'body_bn', 'category', 'published_at']);

        return $this->success([
            'profile' => $profile,
            'assignments' => $assignments,
            'routines' => $routines,
            'exam_subjects' => $pendingExamSubjects,
            'notices' => $notices,
        ]);
    }

    /**
     * Strictly scoped Student Portal payload (SRS §16).
     */
    public function student(Request $request): JsonResponse
    {
        $user = $request->user();
        $student = Student::query()->where('user_id', $user->id)->first();
        abort_unless($student !== null, 403, __('No student profile is linked to this account.'));

        if ($request->query('student_id') && (int) $request->query('student_id') !== $student->id) {
            abort(403, __('You are only authorized to access your own student records.'));
        }

        return $this->success($this->buildStudentOverview($student, ['all', 'students']));
    }

    /**
     * Parent / Guardian verified linked children list (SRS §17).
     */
    public function guardianChildren(Request $request): JsonResponse
    {
        $guardian = Guardian::query()->where('user_id', $request->user()->id)->first();
        abort_unless($guardian !== null, 403, __('No guardian profile is linked to this account.'));

        $children = $guardian->students()
            ->wherePivot('is_verified', true)
            ->with(['enrollments' => fn ($q) => $q->where('status', 'active')->with(['schoolClass:id,name,name_bn', 'section:id,name,name_bn', 'academicSession:id,name,name_bn'])])
            ->get(['students.id', 'students.student_id_code', 'students.name', 'students.name_bn', 'students.status']);

        return $this->success([
            'guardian' => $guardian,
            'children' => $children,
        ]);
    }

    /**
     * Strict per-child isolation for Guardian Portal (SRS §17):
     * rejects unlinked OR unverified student links with HTTP 403.
     */
    public function guardianChild(Request $request, Student $student): JsonResponse
    {
        $guardian = Guardian::query()->where('user_id', $request->user()->id)->first();
        abort_unless($guardian !== null, 403, __('No guardian profile is linked to this account.'));

        $isVerifiedChild = $guardian->students()
            ->wherePivot('is_verified', true)
            ->where('students.id', $student->id)
            ->exists();

        abort_unless($isVerifiedChild, 403, __('You do not have verified access to this student.'));

        return $this->success($this->buildStudentOverview($student, ['all', 'guardians']));
    }

    /**
     * @param  list<string>  $noticeAudiences
     * @return array<string, mixed>
     */
    private function buildStudentOverview(Student $student, array $noticeAudiences): array
    {
        $student->load([
            'enrollments' => fn ($q) => $q->with(['academicSession:id,name,name_bn', 'schoolClass:id,name,name_bn', 'section:id,name,name_bn'])->orderByDesc('id'),
        ]);

        /** @var Enrollment|null $activeEnrollment */
        $activeEnrollment = $student->enrollments->firstWhere('status', 'active') ?? $student->enrollments->first();

        $attendanceRecords = StudentAttendance::query()
            ->with('status:id,code,name,name_bn,counts_as_present')
            ->where('student_id', $student->id)
            ->orderByDesc('attendance_date')
            ->limit(30)
            ->get();

        $attTotal = StudentAttendance::query()->where('student_id', $student->id)->count();
        $attPresent = StudentAttendance::query()
            ->where('student_id', $student->id)
            ->whereHas('status', fn ($q) => $q->where('counts_as_present', true))
            ->count();

        $invoices = Invoice::query()
            ->with('items')
            ->where('student_id', $student->id)
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $payments = Payment::query()
            ->with(['receipt', 'paymentMethod:id,name,name_bn'])
            ->where('student_id', $student->id)
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $routine = null;
        if ($activeEnrollment) {
            $routine = ClassRoutine::query()
                ->with(['entries.day', 'entries.period', 'entries.subject:id,name,name_bn', 'entries.teacher:id,name,name_bn'])
                ->where('academic_session_id', $activeEnrollment->academic_session_id)
                ->where('school_class_id', $activeEnrollment->school_class_id)
                ->where(function ($q) use ($activeEnrollment): void {
                    $q->where('section_id', $activeEnrollment->section_id)->orWhereNull('section_id');
                })
                ->where('is_published', true)
                ->where('is_active', true)
                ->orderByDesc('section_id')
                ->first();
        }

        // Only published exam results are exposed across current & archived sessions
        $results = ExamStudentResult::query()
            ->with([
                'exam:id,academic_session_id,school_class_id,exam_type_id,name,name_bn,status',
                'exam.academicSession:id,name,name_bn',
                'exam.schoolClass:id,name,name_bn',
                'exam.examType:id,name,name_bn',
                'subjectResults.subject:id,name,name_bn',
            ])
            ->where('student_id', $student->id)
            ->whereHas('exam', fn ($q) => $q->where('status', 'published'))
            ->orderByDesc('id')
            ->get();

        $notices = Notice::query()
            ->where('is_published', true)
            ->whereIn('audience', $noticeAudiences)
            ->orderByDesc('published_at')
            ->limit(10)
            ->get(['id', 'title', 'title_bn', 'body', 'body_bn', 'category', 'published_at']);

        return [
            'student' => $student,
            'active_enrollment' => $activeEnrollment,
            'attendance' => [
                'total_days' => $attTotal,
                'present_days' => $attPresent,
                'percentage' => $attTotal > 0 ? round(($attPresent / $attTotal) * 100, 1) : 0.0,
                'recent' => $attendanceRecords,
            ],
            'finance' => [
                'total_due' => number_format((float) $invoices->whereIn('status', ['issued', 'partially_paid', 'overdue'])->sum('balance_due'), 2, '.', ''),
                'invoices' => $invoices,
                'payments' => $payments,
            ],
            'routine' => $routine,
            'results' => $results,
            'notices' => $notices,
        ];
    }
}
