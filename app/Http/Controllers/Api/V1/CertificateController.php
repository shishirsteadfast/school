<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Admission\Services\IdentifierGeneratorService;
use App\Domains\Audit\Services\AuditLogger;
use App\Domains\Settings\Services\SchoolSettingsService;
use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\CertificateTemplate;
use App\Models\IssuedCertificate;
use App\Models\Student;
use App\Support\ApiResponse;
use App\Support\PdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class CertificateController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly IdentifierGeneratorService $identifierGenerator,
        private readonly AuditLogger $auditLogger,
        private readonly SchoolSettingsService $settings,
        private readonly PdfService $pdfService,
    ) {}

    public function templates(): JsonResponse
    {
        return $this->success(CertificateTemplate::query()->where('is_active', true)->orderBy('id')->get());
    }

    public function storeTemplate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:150'],
            'name_bn' => ['nullable', 'string', 'max:150'],
            'body_template' => ['required', 'string', 'max:10000'],
            'body_template_bn' => ['nullable', 'string', 'max:10000'],
        ]);

        $template = CertificateTemplate::query()->updateOrCreate(
            ['code' => strtoupper(trim($validated['code']))],
            [
                'name' => $validated['name'],
                'name_bn' => $validated['name_bn'] ?? null,
                'body_template' => $validated['body_template'],
                'body_template_bn' => $validated['body_template_bn'] ?? null,
                'is_active' => true,
            ]
        );

        return $this->success($template, __('Certificate template saved.'), 201);
    }

    public function issued(Request $request): JsonResponse
    {
        $list = IssuedCertificate::query()
            ->with(['template:id,code,name,name_bn', 'student:id,student_id_code,name,name_bn'])
            ->when($request->query('student_id'), fn ($q, $id) => $q->where('student_id', (int) $id))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', (string) $s))
            ->orderByDesc('id')
            ->paginate(25);

        return $this->success($list);
    }

    public function issue(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'certificate_template_id' => ['required', 'integer', 'exists:certificate_templates,id'],
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'academic_session_id' => ['nullable', 'integer', 'exists:academic_sessions,id'],
            'issue_date' => ['required', 'date'],
        ]);

        $issued = DB::transaction(function () use ($validated, $request): IssuedCertificate {
            $template = CertificateTemplate::query()->findOrFail($validated['certificate_template_id']);
            $student = Student::query()
                ->with(['enrollments' => fn ($q) => $q->with(['academicSession', 'schoolClass', 'section'])->orderByDesc('id')])
                ->findOrFail($validated['student_id']);

            $latestEnrollment = $student->enrollments->first();
            $session = isset($validated['academic_session_id'])
                ? AcademicSession::query()->find($validated['academic_session_id'])
                : $latestEnrollment?->academicSession;

            $year = $session?->start_date?->format('Y') ?? now()->format('Y');
            $seq = $this->identifierGenerator->nextSequence("certificate:{$year}");
            $certNumber = sprintf('CERT-%s-%05d', $year, $seq);

            $schoolNameEn = (string) $this->settings->get('school.name_en', 'School');
            $schoolNameBn = (string) $this->settings->get('school.name_bn', $schoolNameEn);

            $replacementsEn = [
                '{{student_name}}' => $student->name,
                '{{student_id_code}}' => $student->student_id_code,
                '{{father_name}}' => $student->father_name ?? 'N/A',
                '{{mother_name}}' => $student->mother_name ?? 'N/A',
                '{{class_name}}' => $latestEnrollment?->schoolClass?->name ?? 'N/A',
                '{{session_name}}' => $session?->name ?? 'N/A',
                '{{date_of_birth}}' => $student->date_of_birth?->format('d M Y') ?? 'N/A',
                '{{issue_date}}' => $validated['issue_date'],
                '{{certificate_number}}' => $certNumber,
                '{{school_name}}' => $schoolNameEn,
            ];

            $replacementsBn = [
                '{{student_name}}' => $student->name_bn ?: $student->name,
                '{{student_id_code}}' => $student->student_id_code,
                '{{father_name}}' => $student->father_name ?? 'প্রযোজ্য নয়',
                '{{mother_name}}' => $student->mother_name ?? 'প্রযোজ্য নয়',
                '{{class_name}}' => $latestEnrollment?->schoolClass?->name_bn ?: ($latestEnrollment?->schoolClass?->name ?? ''),
                '{{session_name}}' => $session?->name_bn ?: ($session?->name ?? ''),
                '{{date_of_birth}}' => $student->date_of_birth?->format('d-m-Y') ?? '',
                '{{issue_date}}' => $validated['issue_date'],
                '{{certificate_number}}' => $certNumber,
                '{{school_name}}' => $schoolNameBn,
            ];

            $cert = IssuedCertificate::create([
                'certificate_number' => $certNumber,
                'certificate_template_id' => $template->id,
                'student_id' => $student->id,
                'academic_session_id' => $session?->id,
                'issue_date' => $validated['issue_date'],
                'rendered_body' => strtr($template->body_template, $replacementsEn),
                'rendered_body_bn' => $template->body_template_bn ? strtr($template->body_template_bn, $replacementsBn) : null,
                'student_snapshot' => [
                    'student_id_code' => $student->student_id_code,
                    'name' => $student->name,
                    'name_bn' => $student->name_bn,
                    'father_name' => $student->father_name,
                    'mother_name' => $student->mother_name,
                    'class' => $latestEnrollment?->schoolClass?->name,
                    'session' => $session?->name,
                ],
                'status' => 'issued',
                'issued_by' => $request->user()->id,
            ]);

            $this->auditLogger->log('certificate.issued', $request->user(), $cert, newValues: [
                'certificate_number' => $cert->certificate_number,
                'template' => $template->code,
            ]);

            return $cert->load(['template', 'student']);
        });

        return $this->success($issued, __('Certificate issued successfully.'), 201);
    }

    public function cancel(Request $request, IssuedCertificate $certificate): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        if ($certificate->status === 'cancelled') {
            throw new DomainException(__('Certificate is already cancelled.'), 'ALREADY_CANCELLED', 422);
        }

        $certificate->update([
            'status' => 'cancelled',
            'cancelled_by' => $request->user()->id,
            'cancelled_at' => now(),
            'cancellation_reason' => trim($validated['reason']),
        ]);

        $this->auditLogger->log('certificate.cancelled', $request->user(), $certificate, newValues: ['reason' => $certificate->cancellation_reason]);

        return $this->success($certificate->fresh(['template', 'student']), __('Certificate cancelled while preserving historical record.'));
    }

    public function pdf(IssuedCertificate $certificate): Response
    {
        $certificate->load(['template', 'student']);

        $binary = $this->pdfService->renderView('pdf.certificate', [
            'certificate' => $certificate,
            'schoolNameBn' => (string) $this->settings->get('school.name_bn', 'বিদ্যালয়'),
            'schoolNameEn' => (string) $this->settings->get('school.name_en', 'School'),
            'schoolAddress' => (string) $this->settings->get('school.address_bn', ''),
        ]);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$certificate->certificate_number}.pdf\"",
        ]);
    }
}
