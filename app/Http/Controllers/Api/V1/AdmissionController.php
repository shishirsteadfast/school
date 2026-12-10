<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Admission\Services\AdmissionService;
use App\Domains\Settings\Services\SchoolSettingsService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admission\ApproveAdmissionRequest;
use App\Http\Requests\Api\V1\Admission\RejectAdmissionRequest;
use App\Http\Requests\Api\V1\Admission\SubmitAdmissionApplicationRequest;
use App\Http\Resources\Api\V1\AdmissionApplicationResource;
use App\Http\Resources\Api\V1\EnrollmentResource;
use App\Http\Resources\Api\V1\SchoolClassResource;
use App\Http\Resources\Api\V1\StudentResource;
use App\Models\AcademicSession;
use App\Models\AdmissionApplication;
use App\Models\SchoolClass;
use App\Support\ApiResponse;
use App\Support\PdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class AdmissionController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AdmissionService $admissionService,
        private readonly SchoolSettingsService $settings,
        private readonly PdfService $pdfService,
    ) {}

    public function publicFormConfig(): JsonResponse
    {
        $enabled = (bool) $this->settings->get('portals.public_admission_enabled', true);
        $fields = $this->settings->get('admissions.form_fields', []);
        $currentSession = AcademicSession::query()->where('is_current', true)->first();
        $classes = SchoolClass::query()->where('is_active', true)->orderBy('sequence')->get();

        return $this->success([
            'enabled' => $enabled,
            'current_session' => $currentSession ? [
                'id' => $currentSession->id,
                'name' => $currentSession->name,
                'name_bn' => $currentSession->name_bn,
            ] : null,
            'classes' => SchoolClassResource::collection($classes),
            'form_fields' => $fields,
        ]);
    }

    public function submit(SubmitAdmissionApplicationRequest $request): JsonResponse
    {
        $documents = [];
        $files = $request->file('documents', []);
        $types = $request->input('document_types', []);

        foreach ($files as $index => $file) {
            $documents[] = [
                'type' => (string) ($types[$index] ?? 'attachment'),
                'file' => $file,
            ];
        }

        $application = $this->admissionService->submitApplication(
            data: $request->validated(),
            photo: $request->file('photo'),
            documents: $documents,
            actor: $request->user(),
        );

        return $this->success(new AdmissionApplicationResource($application), __('Admission application submitted successfully.'), 201);
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', AdmissionApplication::class);

        $search = trim((string) $request->query('search', ''));

        $applications = AdmissionApplication::query()
            ->with(['academicSession', 'requestedClass'])
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('application_no', 'like', "%{$search}%")
                        ->orWhere('student_name', 'like', "%{$search}%")
                        ->orWhere('student_name_bn', 'like', "%{$search}%")
                        ->orWhere('guardian_phone', 'like', "%{$search}%");
                });
            })
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', (string) $status))
            ->when($request->query('academic_session_id'), fn ($q, $id) => $q->where('academic_session_id', (int) $id))
            ->when($request->query('requested_class_id'), fn ($q, $id) => $q->where('requested_class_id', (int) $id))
            ->orderByDesc('id')
            ->paginate(min((int) $request->query('per_page', 15), 100));

        return $this->success(AdmissionApplicationResource::collection($applications));
    }

    public function show(AdmissionApplication $admissionApplication): JsonResponse
    {
        $this->authorize('view', $admissionApplication);

        return $this->success(new AdmissionApplicationResource(
            $admissionApplication->load(['academicSession', 'requestedClass.sections', 'approvedStudent', 'documents'])
        ));
    }

    public function review(Request $request, AdmissionApplication $admissionApplication): JsonResponse
    {
        $this->authorize('review', $admissionApplication);

        $validated = $request->validate([
            'internal_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $updated = $this->admissionService->markUnderReview(
            application: $admissionApplication,
            internalNotes: $validated['internal_notes'] ?? null,
            actor: $request->user(),
        );

        return $this->success(new AdmissionApplicationResource($updated), __('Application marked under review.'));
    }

    public function approve(ApproveAdmissionRequest $request, AdmissionApplication $admissionApplication): JsonResponse
    {
        $this->authorize('approve', $admissionApplication);

        $result = $this->admissionService->approve(
            application: $admissionApplication,
            options: $request->validated(),
            actor: $request->user(),
        );

        return $this->success([
            'application' => new AdmissionApplicationResource($result['application']),
            'student' => new StudentResource($result['student']),
            'enrollment' => new EnrollmentResource($result['enrollment']),
            'credentials' => $result['credentials'],
        ], __('Admission application approved successfully.'));
    }

    public function reject(RejectAdmissionRequest $request, AdmissionApplication $admissionApplication): JsonResponse
    {
        $this->authorize('reject', $admissionApplication);

        $updated = $this->admissionService->reject(
            application: $admissionApplication,
            reason: $request->string('rejection_reason')->toString(),
            internalNotes: $request->validated('internal_notes'),
            actor: $request->user(),
        );

        return $this->success(new AdmissionApplicationResource($updated), __('Admission application rejected.'));
    }

    public function pdf(AdmissionApplication $admissionApplication): Response
    {
        $this->authorize('view', $admissionApplication);

        $admissionApplication->load(['academicSession', 'requestedClass']);

        $logoFile = public_path('images/school-logo.jpg');
        $logoDataUri = is_file($logoFile)
            ? 'data:image/jpeg;base64,'.base64_encode((string) file_get_contents($logoFile))
            : null;

        $photoDataUri = null;
        if ($admissionApplication->photo_path && Storage::disk('local')->exists($admissionApplication->photo_path)) {
            $mime = Storage::disk('local')->mimeType($admissionApplication->photo_path) ?: 'image/jpeg';
            $photoDataUri = "data:{$mime};base64,".base64_encode((string) Storage::disk('local')->get($admissionApplication->photo_path));
        }

        $binary = $this->pdfService->renderView('pdf.admission-form', [
            'application' => $admissionApplication,
            'logoDataUri' => $logoDataUri,
            'photoDataUri' => $photoDataUri,
            'schoolNameBn' => (string) $this->settings->get('school.name_bn', 'বর্ণমালা মডেল স্কুল'),
            'schoolNameEn' => (string) $this->settings->get('school.name_en', 'Barnomala Model School'),
            'schoolAddress' => (string) $this->settings->get('school.address_bn', 'পান্ডুল, উলিপুর, কুড়িগ্রাম'),
            'schoolPhone' => (string) $this->settings->get('school.phone', '01717-728779'),
        ]);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$admissionApplication->application_no}.pdf\"",
        ]);
    }
}
