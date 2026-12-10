<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Exam\Services\MarksAndWorkflowService;
use App\Domains\Exam\Services\ResultCalculationEngine;
use App\Domains\Settings\Services\SchoolSettingsService;
use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamStudentResult;
use App\Models\ExamSubject;
use App\Models\Student;
use App\Models\StudentMark;
use App\Support\ApiResponse;
use App\Support\PdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ExamResultController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly MarksAndWorkflowService $workflowService,
        private readonly ResultCalculationEngine $calculationEngine,
        private readonly PdfService $pdfService,
        private readonly SchoolSettingsService $settings,
    ) {}

    public function marksIndex(ExamSubject $examSubject): JsonResponse
    {
        $marks = StudentMark::query()
            ->with('student:id,student_id_code,name,name_bn')
            ->where('exam_subject_id', $examSubject->id)
            ->get();

        return $this->success($marks);
    }

    public function enterMarks(Request $request, ExamSubject $examSubject): JsonResponse
    {
        $validated = $request->validate([
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.student_id' => ['required', 'integer', 'exists:students,id'],
            'entries.*.component_id' => ['required', 'integer', 'exists:exam_mark_components,id'],
            'entries.*.marks_obtained' => ['nullable', 'numeric', 'min:0'],
            'entries.*.is_absent' => ['sometimes', 'boolean'],
            'entries.*.remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $saved = $this->workflowService->enterMarks($examSubject, $validated['entries'], $request->user());

        return $this->success(['saved_count' => count($saved)], __('Marks saved successfully.'));
    }

    public function submitMarks(Request $request, ExamSubject $examSubject): JsonResponse
    {
        return $this->success(
            $this->workflowService->submitSubjectMarks($examSubject, $request->user()),
            __('Marks submitted for verification.')
        );
    }

    public function verifyMarks(Request $request, ExamSubject $examSubject): JsonResponse
    {
        return $this->success(
            $this->workflowService->verifySubjectMarks($examSubject, $request->user()),
            __('Marks verified and locked.')
        );
    }

    public function calculate(Request $request, Exam $exam): JsonResponse
    {
        $results = $this->calculationEngine->calculateForExam($exam, $request->user());

        return $this->success([
            'exam' => $exam->fresh(),
            'results_count' => $results->count(),
            'results' => $results,
        ], __('Exam results calculated successfully.'));
    }

    public function approve(Request $request, Exam $exam): JsonResponse
    {
        return $this->success($this->workflowService->approveExam($exam, $request->user()), __('Exam approved.'));
    }

    public function publish(Request $request, Exam $exam): JsonResponse
    {
        return $this->success($this->workflowService->publishExam($exam, $request->user()), __('Exam results published.'));
    }

    public function unpublish(Request $request, Exam $exam): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        return $this->success(
            $this->workflowService->unpublishExam($exam, $validated['reason'], $request->user()),
            __('Exam results unpublished.')
        );
    }

    public function results(Request $request, Exam $exam): JsonResponse
    {
        $results = ExamStudentResult::query()
            ->with(['student:id,student_id_code,name,name_bn', 'enrollment.section:id,name,name_bn', 'subjectResults.subject'])
            ->where('exam_id', $exam->id)
            ->when($request->query('section_id'), fn ($q, $secId) => $q->whereHas('enrollment', fn ($eq) => $eq->where('section_id', (int) $secId)))
            ->when($request->query('result_status'), fn ($q, $status) => $q->where('result_status', (string) $status))
            ->orderByRaw('merit_position IS NULL, merit_position ASC')
            ->orderBy('exam_roll')
            ->paginate(min((int) $request->query('per_page', 30), 100));

        return $this->success([
            'exam' => $exam->load(['academicSession', 'schoolClass', 'examType', 'subjects.subject']),
            'results' => $results,
        ]);
    }

    public function studentMarksheet(Request $request, Exam $exam, Student $student): JsonResponse
    {
        $this->authorize('view', $student);

        if (! $request->user()->can('exams.manage') && ! $request->user()->can('results.approve') && $exam->status !== 'published') {
            throw new DomainException(__('Result is not published yet.'), 'RESULT_NOT_PUBLISHED', 403);
        }

        $result = ExamStudentResult::query()
            ->with(['student:id,student_id_code,admission_roll,name,name_bn', 'enrollment.section', 'subjectResults.subject'])
            ->where('exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->firstOrFail();

        return $this->success([
            'exam' => $exam->load(['academicSession', 'schoolClass', 'examType']),
            'result' => $result,
        ]);
    }

    public function marksheetPdf(Request $request, Exam $exam, Student $student): Response
    {
        $this->authorize('view', $student);

        if (! $request->user()->can('exams.manage') && ! $request->user()->can('results.approve') && $exam->status !== 'published') {
            abort(403, 'Result not published yet.');
        }

        $exam->load(['academicSession', 'schoolClass', 'examType']);
        $result = ExamStudentResult::query()
            ->with(['student', 'subjectResults.subject'])
            ->where('exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->firstOrFail();

        $binary = $this->pdfService->renderView('pdf.marksheet', [
            'exam' => $exam,
            'result' => $result,
            'schoolNameBn' => (string) $this->settings->get('school.name_bn', 'বিদ্যালয়'),
            'schoolNameEn' => (string) $this->settings->get('school.name_en', 'School'),
            'schoolAddress' => (string) $this->settings->get('school.address_bn', ''),
        ]);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"marksheet-{$student->student_id_code}.pdf\"",
        ]);
    }

    public function tabulationPdf(Exam $exam): Response
    {
        $exam->load(['academicSession', 'schoolClass', 'subjects.subject']);
        $results = ExamStudentResult::query()
            ->with(['student', 'subjectResults'])
            ->where('exam_id', $exam->id)
            ->orderByRaw('merit_position IS NULL, merit_position ASC')
            ->orderBy('exam_roll')
            ->get();

        $binary = $this->pdfService->renderView('pdf.tabulation', [
            'exam' => $exam,
            'results' => $results,
            'schoolNameBn' => (string) $this->settings->get('school.name_bn', 'বিদ্যালয়'),
            'schoolNameEn' => (string) $this->settings->get('school.name_en', 'School'),
        ], ['orientation' => 'L']);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"tabulation-exam-{$exam->id}.pdf\"",
        ]);
    }

    public function publicExams(): JsonResponse
    {
        $exams = Exam::query()
            ->with(['academicSession:id,name,name_bn', 'schoolClass:id,name,name_bn', 'examType:id,name,name_bn'])
            ->where('status', 'published')
            ->where('public_lookup_enabled', true)
            ->orderByDesc('id')
            ->get(['id', 'academic_session_id', 'school_class_id', 'exam_type_id', 'name', 'name_bn']);

        return $this->success($exams);
    }

    /**
     * Privacy-safe public result search (SRS §5.3).
     * Never exposes phone, address, DOB, or unpublished exams.
     */
    public function publicSearch(Request $request): JsonResponse
    {
        if (! (bool) $this->settings->get('portals.public_result_search_enabled', true)) {
            throw new DomainException(__('Public result search is currently disabled.'), 'PUBLIC_RESULT_DISABLED', 403);
        }

        $validated = $request->validate([
            'exam_id' => ['required', 'integer', 'exists:exams,id'],
            'lookup_value' => ['required', 'string', 'max:64'],
        ]);

        $exam = Exam::query()
            ->with(['academicSession:id,name,name_bn', 'schoolClass:id,name,name_bn', 'examType:id,name,name_bn'])
            ->findOrFail($validated['exam_id']);

        if ($exam->status !== 'published' || ! $exam->public_lookup_enabled) {
            throw new DomainException(__('Published results are not available for this exam.'), 'RESULT_NOT_PUBLISHED', 404);
        }

        $allowedKeys = (array) $this->settings->get('results.public_search_keys', ['student_id', 'exam_roll']);
        $showMerit = (bool) $this->settings->get('results.show_merit_position', true);
        $queryValue = trim($validated['lookup_value']);

        $result = ExamStudentResult::query()
            ->with(['student:id,student_id_code,admission_roll,name,name_bn', 'subjectResults.subject:id,name,name_bn,code'])
            ->where('exam_id', $exam->id)
            ->where(function ($q) use ($allowedKeys, $queryValue): void {
                if (in_array('student_id', $allowedKeys, true)) {
                    $q->orWhereHas('student', fn ($sq) => $sq->where('student_id_code', $queryValue));
                }
                if (in_array('admission_roll', $allowedKeys, true)) {
                    $q->orWhereHas('student', fn ($sq) => $sq->where('admission_roll', $queryValue));
                }
                if (in_array('exam_roll', $allowedKeys, true)) {
                    $q->orWhere('exam_roll', $queryValue);
                }
            })
            ->first();

        if (! $result) {
            throw new DomainException(__('No published result matched the provided identifier.'), 'RESULT_NOT_FOUND', 404);
        }

        return $this->success([
            'exam' => [
                'id' => $exam->id,
                'name' => $exam->name,
                'name_bn' => $exam->name_bn,
                'session' => $exam->academicSession->name,
                'class' => $exam->schoolClass->name_bn ?: $exam->schoolClass->name,
            ],
            'student' => [
                'student_id_code' => $result->student->student_id_code,
                'name' => $result->student->name,
                'name_bn' => $result->student->name_bn,
                'exam_roll' => $result->exam_roll,
            ],
            'summary' => [
                'total_marks_obtained' => $result->total_marks_obtained,
                'total_full_marks' => $result->total_full_marks,
                'percentage' => $result->percentage,
                'gpa' => $result->gpa,
                'letter_grade' => $result->letter_grade,
                'result_status' => $result->result_status,
                'merit_position' => $showMerit ? $result->merit_position : null,
            ],
            'subjects' => $result->subjectResults->map(fn ($sr) => [
                'subject' => $sr->subject->name_bn ?: $sr->subject->name,
                'is_optional' => $sr->is_optional,
                'is_absent' => $sr->is_absent,
                'marks_obtained' => $sr->marks_obtained,
                'full_marks' => $sr->full_marks,
                'letter_grade' => $sr->letter_grade,
                'grade_point' => $sr->grade_point,
                'is_passed' => $sr->is_passed,
            ]),
        ]);
    }
}
