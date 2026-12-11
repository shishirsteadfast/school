<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Admission\Services\AdmissionFormPdfService;
use App\Domains\Attendance\Services\AttendanceService;
use App\Domains\Audit\Services\AuditLogPresenter;
use App\Domains\Student\Services\StudentService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Student\EnrollStudentRequest;
use App\Http\Requests\Api\V1\Student\LinkGuardianRequest;
use App\Http\Requests\Api\V1\Student\StoreStudentRequest;
use App\Http\Requests\Api\V1\Student\TransitionStudentStatusRequest;
use App\Http\Requests\Api\V1\Student\UpdateStudentRequest;
use App\Http\Resources\Api\V1\AdmissionApplicationResource;
use App\Http\Resources\Api\V1\AuditLogResource;
use App\Http\Resources\Api\V1\EnrollmentResource;
use App\Http\Resources\Api\V1\GuardianResource;
use App\Http\Resources\Api\V1\StudentResource;
use App\Models\AuditLog;
use App\Models\BookIssue;
use App\Models\ExamStudentResult;
use App\Models\Guardian;
use App\Models\Homework;
use App\Models\Invoice;
use App\Models\IssuedCertificate;
use App\Models\Payment;
use App\Models\PromotionRecord;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentDocument;
use App\Models\StudentFeeAssignment;
use App\Models\StudentFeeScheme;
use App\Support\ApiResponse;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly StudentService $studentService,
        private readonly AdmissionFormPdfService $admissionFormPdfService,
        private readonly AttendanceService $attendanceService,
        private readonly AuditLogPresenter $auditLogPresenter,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Student::class);

        $search = trim((string) $request->query('search', ''));

        $students = Student::query()
            ->with(['activeEnrollment.schoolClass', 'activeEnrollment.section', 'activeEnrollment.academicSession', 'guardians'])
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('student_id_code', 'like', "%{$search}%")
                        ->orWhere('admission_roll', 'like', "%{$search}%")
                        ->orWhere('form_number', 'like', "%{$search}%")
                        ->orWhere('birth_registration_no', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('name_bn', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('father_phone', 'like', "%{$search}%")
                        ->orWhere('mother_phone', 'like', "%{$search}%");
                });
            })
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', (string) $status))
            ->when($request->query('school_class_id') || $request->query('academic_session_id') || $request->query('section_id'), function ($q) use ($request): void {
                $q->whereHas('enrollments', function ($eq) use ($request): void {
                    if ($request->query('academic_session_id')) {
                        $eq->where('academic_session_id', (int) $request->query('academic_session_id'));
                    }
                    if ($request->query('school_class_id')) {
                        $eq->where('school_class_id', (int) $request->query('school_class_id'));
                    }
                    if ($request->query('section_id')) {
                        $eq->where('section_id', (int) $request->query('section_id'));
                    }
                    if ($request->boolean('only_active_enrollment', true)) {
                        $eq->where('status', 'active');
                    }
                });
            })
            ->orderByDesc('id')
            ->paginate(min((int) $request->query('per_page', 15), 100));

        return $this->success(StudentResource::collection($students));
    }

    public function store(StoreStudentRequest $request): JsonResponse
    {
        $student = $this->studentService->createStudent(
            $request->validated(),
            $request->user(),
            $request->file('photo'),
        );

        return $this->success(new StudentResource($student), __('Student created successfully.'), 201);
    }

    public function show(Student $student): JsonResponse
    {
        $this->authorize('view', $student);

        return $this->success(new StudentResource($student->load([
            'user',
            'activeEnrollment.schoolClass',
            'activeEnrollment.section',
            'activeEnrollment.academicSession',
            'enrollments.schoolClass',
            'enrollments.section',
            'enrollments.academicSession',
            'guardians',
            'documents',
            'statusHistories',
        ])));
    }

    public function fullProfile(Request $request, Student $student): JsonResponse
    {
        $this->authorize('view', $student);

        $student->load([
            'user',
            'activeEnrollment.schoolClass',
            'activeEnrollment.section',
            'activeEnrollment.academicSession',
            'enrollments' => fn ($q) => $q->with(['schoolClass', 'section', 'academicSession'])->orderByDesc('id'),
            'guardians',
            'documents.uploadedBy:id,name,name_bn',
            'statusHistories' => fn ($q) => $q->with('changedBy:id,name,name_bn')->orderByDesc('id'),
            'admissionApplication.academicSession',
            'admissionApplication.requestedClass',
        ]);

        $sessionId = $request->query('academic_session_id') ? (int) $request->query('academic_session_id') : null;
        $month = $request->query('month') ? (int) $request->query('month') : null;
        $year = $request->query('year') ? (int) $request->query('year') : null;

        $attendanceSummary = $this->attendanceService->studentSummary($student->id, $sessionId, $month, $year);
        $attendanceRecords = StudentAttendance::query()
            ->with([
                'status:id,code,name,name_bn,counts_as_present',
                'academicSession:id,name,name_bn',
                'schoolClass:id,name,name_bn',
                'section:id,name,name_bn',
                'corrections.correctedBy:id,name,name_bn',
            ])
            ->where('student_id', $student->id)
            ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
            ->when($month, fn ($q) => $q->whereMonth('attendance_date', $month))
            ->when($year, fn ($q) => $q->whereYear('attendance_date', $year))
            ->orderByDesc('attendance_date')
            ->limit(250)
            ->get();

        $invoices = Invoice::query()
            ->with([
                'academicSession:id,name,name_bn',
                'items.feeType:id,name,name_bn',
                'items.appliedScheme:id,name,name_bn',
            ])
            ->where('student_id', $student->id)
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->get();

        $payments = Payment::query()
            ->with([
                'paymentMethod:id,name,name_bn',
                'receipt:id,payment_id,receipt_number,issued_at,status',
                'receivedBy:id,name,name_bn',
                'allocations.invoice:id,invoice_number',
            ])
            ->where('student_id', $student->id)
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->get();

        $totalBilled = '0.00';
        $totalDiscount = '0.00';
        $totalDue = '0.00';
        foreach ($invoices as $invoice) {
            if ($invoice->status !== 'cancelled') {
                $totalBilled = Money::add($totalBilled, $invoice->total_payable);
                $totalDiscount = Money::add($totalDiscount, $invoice->discount_total);
            }
            if (in_array($invoice->status, ['issued', 'partially_paid', 'overdue'], true)) {
                $totalDue = Money::add($totalDue, $invoice->balance_due);
            }
        }

        $totalPaid = '0.00';
        foreach ($payments as $payment) {
            if ($payment->status === 'completed') {
                $totalPaid = Money::add($totalPaid, $payment->amount);
            }
        }

        $feeSchemes = StudentFeeScheme::query()
            ->with(['feeScheme:id,name,name_bn,code', 'academicSession:id,name,name_bn'])
            ->where('student_id', $student->id)
            ->orderByDesc('id')
            ->get();

        $feeAssignments = StudentFeeAssignment::query()
            ->with(['feeType:id,name,name_bn', 'academicSession:id,name,name_bn'])
            ->where('student_id', $student->id)
            ->orderByDesc('id')
            ->get();

        $canViewUnpublishedResults = $request->user()?->canAny(['exams.manage', 'results.approve', 'reports.view', 'marks.enter']) ?? false;

        $results = ExamStudentResult::query()
            ->with([
                'exam:id,academic_session_id,school_class_id,exam_type_id,name,name_bn,status',
                'exam.academicSession:id,name,name_bn',
                'exam.schoolClass:id,name,name_bn',
                'exam.examType:id,name,name_bn',
                'enrollment.section:id,name,name_bn',
                'subjectResults.subject:id,name,name_bn,code',
            ])
            ->where('student_id', $student->id)
            ->when(! $canViewUnpublishedResults, fn ($q) => $q->whereHas('exam', fn ($eq) => $eq->where('status', 'published')))
            ->orderByDesc('id')
            ->get();

        $promotions = PromotionRecord::query()
            ->with([
                'batch:id,promotion_rule_id,source_session_id,destination_session_id,source_class_id,destination_class_id,executed_at',
                'batch.sourceSession:id,name,name_bn',
                'batch.destinationSession:id,name,name_bn',
                'batch.sourceClass:id,name,name_bn',
                'batch.destinationClass:id,name,name_bn',
                'fromEnrollment.schoolClass:id,name,name_bn',
                'fromEnrollment.section:id,name,name_bn',
                'toEnrollment.schoolClass:id,name,name_bn',
                'toEnrollment.section:id,name,name_bn',
            ])
            ->where('student_id', $student->id)
            ->orderByDesc('id')
            ->get();

        $enrollments = $student->enrollments;
        $homeworks = Homework::query()
            ->with([
                'schoolClass:id,name,name_bn',
                'section:id,name,name_bn',
                'subject:id,name,name_bn',
                'teacher:id,name,name_bn',
                'completions' => fn ($q) => $q->where('student_id', $student->id),
            ])
            ->where(function ($q) use ($student, $enrollments): void {
                $q->whereHas('completions', fn ($cq) => $cq->where('student_id', $student->id));

                foreach ($enrollments as $en) {
                    $q->orWhere(function ($sub) use ($en): void {
                        $sub->where('is_published', true)
                            ->where('academic_session_id', $en->academic_session_id)
                            ->where('school_class_id', $en->school_class_id)
                            ->where(function ($sq) use ($en): void {
                                $sq->whereNull('section_id')->orWhere('section_id', $en->section_id);
                            });
                    });
                }
            })
            ->orderByDesc('due_date')
            ->limit(50)
            ->get();

        $libraryIssues = BookIssue::query()
            ->with(['book:id,title,title_bn,author,isbn_or_code'])
            ->where('borrower_student_id', $student->id)
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->get();

        $certificates = IssuedCertificate::query()
            ->with(['template:id,code,name,name_bn'])
            ->where('student_id', $student->id)
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->get();

        $documents = $student->documents->map(fn (StudentDocument $doc) => [
            'id' => $doc->id,
            'title' => $doc->title,
            'document_type' => $doc->document_type,
            'mime_type' => $doc->mime_type,
            'file_size' => $doc->file_size,
            'uploaded_by' => $doc->uploadedBy ? [
                'id' => $doc->uploadedBy->id,
                'name' => $doc->uploadedBy->name,
                'name_bn' => $doc->uploadedBy->name_bn,
            ] : null,
            'download_url' => route('api.v1.students.documents.download', ['student' => $student->id, 'document' => $doc->id], false),
            'created_at' => $doc->created_at?->toIso8601String(),
        ]);

        $auditLogs = [];
        if ($request->user()?->canAny(['audit_logs.view', 'students.view'])) {
            $logs = AuditLog::query()
                ->with('actor:id,name,name_bn,phone')
                ->where('auditable_type', Student::class)
                ->where('auditable_id', $student->id)
                ->orderByDesc('id')
                ->limit(30)
                ->get();

            $this->auditLogPresenter->attachPresentations($logs);
            $auditLogs = AuditLogResource::collection($logs)->resolve($request);
        }

        return $this->success([
            'student' => (new StudentResource($student))->resolve($request),
            'admission_application' => $student->admissionApplication
                ? (new AdmissionApplicationResource($student->admissionApplication))->resolve($request)
                : null,
            'enrollments' => EnrollmentResource::collection($student->enrollments)->resolve($request),
            'promotions' => $promotions,
            'status_histories' => $student->statusHistories,
            'attendance' => [
                'summary' => $attendanceSummary,
                'records' => $attendanceRecords,
            ],
            'finance' => [
                'summary' => [
                    'total_billed' => $totalBilled,
                    'total_discount' => $totalDiscount,
                    'total_paid' => $totalPaid,
                    'total_due' => $totalDue,
                ],
                'fee_schemes' => $feeSchemes,
                'fee_assignments' => $feeAssignments,
                'invoices' => $invoices,
                'payments' => $payments,
            ],
            'results' => $results,
            'homework' => $homeworks,
            'library_issues' => $libraryIssues,
            'certificates' => $certificates,
            'documents' => $documents,
            'audit_logs' => $auditLogs,
        ]);
    }

    public function update(UpdateStudentRequest $request, Student $student): JsonResponse
    {
        $this->authorize('update', $student);

        $updated = $this->studentService->updateProfile(
            $student,
            $request->validated(),
            $request->user(),
            $request->file('photo'),
        );

        return $this->success(new StudentResource($updated), __('Student profile updated.'));
    }

    public function photo(Student $student): BinaryFileResponse
    {
        $this->authorize('view', $student);

        if (! $student->photo_path) {
            abort(404);
        }

        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($student->photo_path)) {
                return response()->file(Storage::disk($disk)->path($student->photo_path), [
                    'Cache-Control' => 'private, max-age=300',
                ]);
            }
        }

        abort(404);
    }

    public function pdf(Student $student): Response
    {
        $this->authorize('view', $student);

        $binary = $this->admissionFormPdfService->renderForStudent($student);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$student->student_id_code}-admission-form.pdf\"",
        ]);
    }

    public function downloadDocument(Student $student, StudentDocument $document): StreamedResponse
    {
        $this->authorize('view', $student);

        if ($document->student_id !== $student->id || ! Storage::disk('local')->exists($document->file_path)) {
            abort(404);
        }

        $extension = pathinfo($document->file_path, PATHINFO_EXTENSION);
        $filename = $extension ? "{$document->title}.{$extension}" : $document->title;

        return Storage::disk('local')->download($document->file_path, $filename);
    }

    public function transitionStatus(TransitionStudentStatusRequest $request, Student $student): JsonResponse
    {
        $this->authorize('transfer', $student);

        $updated = $this->studentService->transitionStatus(
            student: $student,
            toStatus: $request->string('status')->toString(),
            reason: $request->string('reason')->toString(),
            transferDate: $request->validated('transfer_date'),
            destinationSchool: $request->validated('destination_school'),
            actor: $request->user(),
        );

        return $this->success(new StudentResource($updated), __('Student status updated.'));
    }

    public function enroll(EnrollStudentRequest $request, Student $student): JsonResponse
    {
        $this->authorize('update', $student);

        $enrollment = $this->studentService->enroll($student, $request->validated(), $request->user());

        return $this->success(new EnrollmentResource($enrollment), __('Student enrolled successfully.'), 201);
    }

    public function linkGuardian(LinkGuardianRequest $request, Student $student): JsonResponse
    {
        $this->authorize('manage', Guardian::class);

        $guardian = $this->studentService->linkGuardian($student, $request->validated(), $request->user());

        return $this->success(new GuardianResource($guardian), __('Guardian linked successfully.'), 201);
    }

    public function verifyGuardian(Request $request, Student $student, Guardian $guardian): JsonResponse
    {
        $this->authorize('manage', Guardian::class);

        $validated = $request->validate([
            'is_verified' => ['required', 'boolean'],
        ]);

        $this->studentService->verifyGuardianLink($student, $guardian, (bool) $validated['is_verified'], $request->user());

        return $this->success(null, __('Guardian verification updated.'));
    }

    public function uploadDocument(Request $request, Student $student): JsonResponse
    {
        $this->authorize('update', $student);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'document_type' => ['nullable', 'string', 'max:64'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
        ]);

        $doc = $this->studentService->uploadDocument(
            student: $student,
            title: $validated['title'],
            type: $validated['document_type'] ?? null,
            file: $request->file('file'),
            actor: $request->user(),
        );

        return $this->success($doc, __('Document uploaded successfully.'), 201);
    }
}
