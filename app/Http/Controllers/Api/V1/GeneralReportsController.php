<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Audit\Services\AuditLogPresenter;
use App\Http\Controllers\Controller;
use App\Models\AdmissionApplication;
use App\Models\AuditLog;
use App\Models\BookIssue;
use App\Models\Enrollment;
use App\Models\ExamStudentResult;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PromotionRecord;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\TeacherAssignment;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GeneralReportsController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AuditLogPresenter $auditLogPresenter,
    ) {}

    /**
     * Unified paginated + CSV-exportable SRS §19.2 Reports Engine across all 11 report families.
     */
    public function show(Request $request, string $family): JsonResponse|StreamedResponse
    {
        if ($request->query('export') === 'csv') {
            abort_unless($request->user()->can('reports.export'), 403, __('Missing permission: reports.export'));
        }

        [$columns, $rowsQuery, $mapper] = match ($family) {
            'students' => [
                ['Student ID', 'Name', 'Phone', 'Gender', 'Status', 'Class', 'Roll'],
                Student::query()
                    ->with(['enrollments' => fn ($q) => $q->where('status', 'active')->with('schoolClass:id,name')])
                    ->when($request->query('status'), fn (Builder $q, $v) => $q->where('status', (string) $v))
                    ->orderBy('student_id_code'),
                fn (Student $s) => [
                    $s->student_id_code,
                    $s->name_bn ?: $s->name,
                    $s->guardian_phone ?: '',
                    $s->gender ?? '',
                    $s->status,
                    $s->enrollments->first()?->schoolClass?->name ?? '',
                    $s->enrollments->first()?->class_roll ?? '',
                ],
            ],
            'admissions' => [
                ['Application No', 'Student Name', 'Class', 'Session', 'Phone', 'Status', 'Submitted At'],
                AdmissionApplication::query()
                    ->with(['desiredClass:id,name', 'academicSession:id,name'])
                    ->when($request->query('status'), fn (Builder $q, $v) => $q->where('status', (string) $v))
                    ->orderByDesc('id'),
                fn (AdmissionApplication $a) => [
                    $a->application_number,
                    $a->student_name_bn ?: $a->student_name,
                    $a->desiredClass?->name ?? '',
                    $a->academicSession?->name ?? '',
                    $a->guardian_phone,
                    $a->status,
                    $a->submitted_at?->toDateString() ?? '',
                ],
            ],
            'roster' => [
                ['Roll', 'Student ID', 'Student Name', 'Session', 'Class', 'Section', 'Status'],
                Enrollment::query()
                    ->with(['student:id,student_id_code,name,name_bn', 'academicSession:id,name', 'schoolClass:id,name', 'section:id,name'])
                    ->when($request->query('academic_session_id'), fn (Builder $q, $v) => $q->where('academic_session_id', (int) $v))
                    ->when($request->query('school_class_id'), fn (Builder $q, $v) => $q->where('school_class_id', (int) $v))
                    ->when($request->query('section_id'), fn (Builder $q, $v) => $q->where('section_id', (int) $v))
                    ->orderBy('class_roll'),
                fn (Enrollment $e) => [
                    $e->class_roll ?? '',
                    $e->student?->student_id_code ?? '',
                    $e->student?->name_bn ?: ($e->student?->name ?? ''),
                    $e->academicSession?->name ?? '',
                    $e->schoolClass?->name ?? '',
                    $e->section?->name ?? '',
                    $e->status,
                ],
            ],
            'attendance' => [
                ['Date', 'Student ID', 'Student Name', 'Class', 'Status Code', 'Remarks'],
                StudentAttendance::query()
                    ->with(['student:id,student_id_code,name,name_bn', 'schoolClass:id,name'])
                    ->when($request->query('from_date'), fn (Builder $q, $v) => $q->whereDate('attendance_date', '>=', (string) $v))
                    ->when($request->query('to_date'), fn (Builder $q, $v) => $q->whereDate('attendance_date', '<=', (string) $v))
                    ->when($request->query('school_class_id'), fn (Builder $q, $v) => $q->where('school_class_id', (int) $v))
                    ->orderByDesc('attendance_date'),
                fn (StudentAttendance $a) => [
                    $a->attendance_date?->toDateString() ?? '',
                    $a->student?->student_id_code ?? '',
                    $a->student?->name_bn ?: ($a->student?->name ?? ''),
                    $a->schoolClass?->name ?? '',
                    $a->status_code,
                    $a->remarks ?? '',
                ],
            ],
            'finance-collection' => [
                ['Reference', 'Student ID', 'Student Name', 'Method', 'Amount (BDT)', 'Paid At', 'Status'],
                Payment::query()
                    ->with(['student:id,student_id_code,name', 'paymentMethod:id,name'])
                    ->when($request->query('from_date'), fn (Builder $q, $v) => $q->whereDate('paid_at', '>=', (string) $v))
                    ->when($request->query('to_date'), fn (Builder $q, $v) => $q->whereDate('paid_at', '<=', (string) $v))
                    ->orderByDesc('id'),
                fn (Payment $p) => [
                    $p->payment_reference,
                    $p->student?->student_id_code ?? '',
                    $p->student?->name ?? '',
                    $p->paymentMethod?->name ?? '',
                    $p->amount,
                    $p->paid_at?->toDateTimeString() ?? '',
                    $p->status,
                ],
            ],
            'finance-due' => [
                ['Invoice No', 'Student ID', 'Student Name', 'Total Payable', 'Paid', 'Balance Due', 'Due Date', 'Status'],
                Invoice::query()
                    ->with('student:id,student_id_code,name')
                    ->whereIn('status', ['issued', 'partially_paid', 'overdue'])
                    ->where('balance_due', '>', 0)
                    ->when($request->query('academic_session_id'), fn (Builder $q, $v) => $q->where('academic_session_id', (int) $v))
                    ->orderByDesc('balance_due'),
                fn (Invoice $i) => [
                    $i->invoice_number,
                    $i->student?->student_id_code ?? '',
                    $i->student?->name ?? '',
                    $i->total_payable,
                    $i->amount_paid,
                    $i->balance_due,
                    $i->due_date?->toDateString() ?? '',
                    $i->status,
                ],
            ],
            'results' => [
                ['Exam', 'Student ID', 'Student Name', 'Total', 'Percentage', 'GPA', 'Grade', 'Merit Rank', 'Status'],
                ExamStudentResult::query()
                    ->with(['exam:id,name', 'student:id,student_id_code,name'])
                    ->when($request->query('exam_id'), fn (Builder $q, $v) => $q->where('exam_id', (int) $v))
                    ->orderBy('merit_position')
                    ->orderByDesc('gpa'),
                fn (ExamStudentResult $r) => [
                    $r->exam?->name ?? '',
                    $r->student?->student_id_code ?? '',
                    $r->student?->name ?? '',
                    $r->total_marks_obtained,
                    $r->percentage,
                    $r->gpa,
                    $r->letter_grade,
                    $r->merit_position ?? '',
                    $r->result_status,
                ],
            ],
            'promotions' => [
                ['Batch ID', 'Student ID', 'Student Name', 'Decision', 'Manual Override', 'Override Reason', 'Executed At'],
                PromotionRecord::query()
                    ->with(['student:id,student_id_code,name', 'batch:id,executed_at'])
                    ->orderByDesc('id'),
                fn (PromotionRecord $r) => [
                    $r->promotion_batch_id,
                    $r->student?->student_id_code ?? '',
                    $r->student?->name ?? '',
                    $r->decision,
                    $r->is_manual_override ? 'Yes' : 'No',
                    $r->override_reason ?? '',
                    $r->batch?->executed_at?->toDateTimeString() ?? '',
                ],
            ],
            'teacher-assignments' => [
                ['Teacher', 'Session', 'Class', 'Section', 'Subject', 'Class Teacher'],
                TeacherAssignment::query()
                    ->with(['teacher:id,name,name_bn', 'academicSession:id,name', 'schoolClass:id,name', 'section:id,name', 'subject:id,name'])
                    ->where('is_active', true)
                    ->orderBy('school_class_id'),
                fn (TeacherAssignment $ta) => [
                    $ta->teacher?->name_bn ?: ($ta->teacher?->name ?? ''),
                    $ta->academicSession?->name ?? '',
                    $ta->schoolClass?->name ?? '',
                    $ta->section?->name ?? 'All',
                    $ta->subject?->name ?? '-',
                    $ta->is_class_teacher ? 'Yes' : 'No',
                ],
            ],
            'library' => [
                ['Book Code', 'Book Title', 'Borrower Type', 'Borrower Name', 'Issue Date', 'Due Date', 'Return Date', 'Fine', 'Status'],
                BookIssue::query()
                    ->with(['book:id,title,isbn_or_code', 'student:id,student_id_code,name', 'user:id,name'])
                    ->when($request->query('status'), fn (Builder $q, $v) => $q->where('status', (string) $v))
                    ->orderByDesc('id'),
                fn (BookIssue $bi) => [
                    $bi->book?->isbn_or_code ?? '',
                    $bi->book?->title ?? '',
                    $bi->borrower_type,
                    $bi->student?->name ?? $bi->user?->name ?? '',
                    $bi->issue_date?->toDateString() ?? '',
                    $bi->due_date?->toDateString() ?? '',
                    $bi->return_date?->toDateString() ?? '',
                    $bi->fine_amount,
                    $bi->status,
                ],
            ],
            'audit-activity' => [
                ['ID', 'Event', 'Details', 'Actor', 'Entity Type', 'Entity ID', 'Created At'],
                AuditLog::query()
                    ->with('actor:id,name,name_bn')
                    ->orderByDesc('id'),
                function (AuditLog $log): array {
                    $presentation = $log->presentation ?? $this->auditLogPresenter->present($log);

                    return [
                        $log->id,
                        $presentation['title'],
                        $presentation['detail'] ?? '',
                        $presentation['actor_label'],
                        $log->auditable_type ?? '',
                        $log->auditable_id ?? '',
                        $log->created_at?->toDateTimeString() ?? '',
                    ];
                },
            ],
            default => abort(404, __('Unknown report family.')),
        };

        if ($request->query('export') === 'csv') {
            return response()->streamDownload(function () use ($columns, $rowsQuery, $mapper, $family): void {
                $handle = fopen('php://output', 'w');
                if ($handle === false) {
                    return;
                }
                fwrite($handle, "\xEF\xBB\xBF");
                fputcsv($handle, $columns);
                $rowsQuery->chunk(200, function ($chunk) use ($handle, $mapper, $family): void {
                    if ($family === 'audit-activity') {
                        $this->auditLogPresenter->attachPresentations($chunk);
                    }
                    foreach ($chunk as $item) {
                        fputcsv($handle, $mapper($item));
                    }
                });
                fclose($handle);
            }, "{$family}-report.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $paginated = $rowsQuery->paginate(min((int) $request->query('per_page', 25), 100));
        if ($family === 'audit-activity') {
            $this->auditLogPresenter->attachPresentations($paginated->getCollection());
        }
        $paginated->setCollection(
            $paginated->getCollection()->map($mapper)
        );

        return $this->success([
            'family' => $family,
            'columns' => $columns,
            'rows' => $paginated,
        ]);
    }
}
