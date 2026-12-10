<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Academic\Services\AcademicConfigurationService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Academic\AssignClassSubjectRequest;
use App\Http\Requests\Api\V1\Academic\StoreSubjectRequest;
use App\Http\Requests\Api\V1\Academic\UpdateSubjectRequest;
use App\Http\Resources\Api\V1\ClassSubjectResource;
use App\Http\Resources\Api\V1\SubjectResource;
use App\Models\ClassSubject;
use App\Models\Subject;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AcademicConfigurationService $academicService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $subjects = Subject::query()
            ->when($search !== '', function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('name_bn', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            })
            ->when($request->boolean('only_active'), fn ($q) => $q->where('is_active', true))
            ->orderBy('code')
            ->get();

        return $this->success(SubjectResource::collection($subjects));
    }

    public function store(StoreSubjectRequest $request): JsonResponse
    {
        $subject = $this->academicService->createSubject($request->validated(), $request->user());

        return $this->success(new SubjectResource($subject), __('Subject created successfully.'), 201);
    }

    public function update(UpdateSubjectRequest $request, Subject $subject): JsonResponse
    {
        $updated = $this->academicService->updateSubject($subject, $request->validated(), $request->user());

        return $this->success(new SubjectResource($updated), __('Subject updated successfully.'));
    }

    public function classSubjects(Request $request): JsonResponse
    {
        $items = ClassSubject::query()
            ->with(['academicSession', 'schoolClass', 'subject'])
            ->when($request->query('academic_session_id'), fn ($q, $id) => $q->where('academic_session_id', (int) $id))
            ->when($request->query('school_class_id'), fn ($q, $id) => $q->where('school_class_id', (int) $id))
            ->when($request->boolean('only_active'), fn ($q) => $q->where('is_active', true))
            ->orderBy('school_class_id')
            ->orderBy('subject_id')
            ->get();

        return $this->success(ClassSubjectResource::collection($items));
    }

    public function assignClassSubject(AssignClassSubjectRequest $request): JsonResponse
    {
        $record = $this->academicService->assignSubjectToClass($request->validated(), $request->user());

        return $this->success(new ClassSubjectResource($record), __('Subject assigned to class.'), 201);
    }

    public function toggleClassSubject(Request $request, ClassSubject $classSubject): JsonResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $classSubject->update(['is_active' => (bool) $validated['is_active']]);

        return $this->success(new ClassSubjectResource($classSubject->fresh(['academicSession', 'schoolClass', 'subject'])), __('Class subject status updated.'));
    }
}
