<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Student\Services\StudentService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Student\EnrollStudentRequest;
use App\Http\Requests\Api\V1\Student\LinkGuardianRequest;
use App\Http\Requests\Api\V1\Student\StoreStudentRequest;
use App\Http\Requests\Api\V1\Student\TransitionStudentStatusRequest;
use App\Http\Requests\Api\V1\Student\UpdateStudentRequest;
use App\Http\Resources\Api\V1\EnrollmentResource;
use App\Http\Resources\Api\V1\GuardianResource;
use App\Http\Resources\Api\V1\StudentResource;
use App\Models\Guardian;
use App\Models\Student;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly StudentService $studentService,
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
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('name_bn', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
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
        $student = $this->studentService->createStudent($request->validated(), $request->user());

        return $this->success(new StudentResource($student), __('Student created successfully.'), 201);
    }

    public function show(Student $student): JsonResponse
    {
        $this->authorize('view', $student);

        return $this->success(new StudentResource($student->load([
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

    public function update(UpdateStudentRequest $request, Student $student): JsonResponse
    {
        $this->authorize('update', $student);

        $updated = $this->studentService->updateProfile($student, $request->validated(), $request->user());

        return $this->success(new StudentResource($updated), __('Student profile updated.'));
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
