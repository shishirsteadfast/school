<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Academic\Services\AcademicConfigurationService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Academic\AssignTeacherRequest;
use App\Http\Requests\Api\V1\Academic\UpsertTeacherProfileRequest;
use App\Http\Resources\Api\V1\TeacherAssignmentResource;
use App\Http\Resources\Api\V1\TeacherProfileResource;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\TeacherAssignment;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TeacherController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AcademicConfigurationService $academicService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $teachers = User::query()
            ->role('Teacher')
            ->with(['teacherProfile', 'roles'])
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('name_bn', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(min((int) $request->query('per_page', 15), 100));

        return $this->success(UserResource::collection($teachers));
    }

    public function upsertProfile(UpsertTeacherProfileRequest $request, User $teacher): JsonResponse
    {
        $profile = $this->academicService->upsertTeacherProfile($teacher, $request->validated(), $request->user());

        return $this->success(new TeacherProfileResource($profile), __('Teacher profile saved.'));
    }

    public function assignments(Request $request): JsonResponse
    {
        $assignments = TeacherAssignment::query()
            ->with(['academicSession', 'teacher', 'schoolClass', 'section', 'subject'])
            ->when($request->query('academic_session_id'), fn ($q, $id) => $q->where('academic_session_id', (int) $id))
            ->when($request->query('teacher_id'), fn ($q, $id) => $q->where('teacher_id', (int) $id))
            ->when($request->query('school_class_id'), fn ($q, $id) => $q->where('school_class_id', (int) $id))
            ->orderByDesc('id')
            ->get();

        return $this->success(TeacherAssignmentResource::collection($assignments));
    }

    public function assign(AssignTeacherRequest $request): JsonResponse
    {
        $assignment = $this->academicService->assignTeacher($request->validated(), $request->user());

        return $this->success(new TeacherAssignmentResource($assignment), __('Teacher assigned successfully.'), 201);
    }

    public function toggleAssignment(Request $request, TeacherAssignment $teacherAssignment): JsonResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $teacherAssignment->update(['is_active' => (bool) $validated['is_active']]);

        return $this->success(
            new TeacherAssignmentResource($teacherAssignment->fresh(['academicSession', 'teacher', 'schoolClass', 'section', 'subject'])),
            __('Teacher assignment updated.')
        );
    }
}
