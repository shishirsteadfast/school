<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Academic\Services\AcademicConfigurationService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Academic\ReorderSchoolClassesRequest;
use App\Http\Requests\Api\V1\Academic\StoreSchoolClassRequest;
use App\Http\Requests\Api\V1\Academic\UpdateSchoolClassRequest;
use App\Http\Resources\Api\V1\SchoolClassResource;
use App\Models\SchoolClass;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SchoolClassController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AcademicConfigurationService $academicService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', SchoolClass::class);

        $includeInactive = $request->boolean('include_inactive', true);
        $classes = SchoolClass::query()
            ->with(['sections' => fn ($q) => $q->orderBy('name')])
            ->when(! $includeInactive, fn ($q) => $q->where('is_active', true))
            ->orderBy('sequence')
            ->orderBy('id')
            ->get();

        return $this->success(SchoolClassResource::collection($classes));
    }

    public function store(StoreSchoolClassRequest $request): JsonResponse
    {
        $schoolClass = $this->academicService->createClass($request->validated(), $request->user());

        return $this->success(new SchoolClassResource($schoolClass), __('Class created successfully.'), 201);
    }

    public function update(UpdateSchoolClassRequest $request, SchoolClass $schoolClass): JsonResponse
    {
        $this->authorize('update', $schoolClass);

        $updated = $this->academicService->updateClass($schoolClass, $request->validated(), $request->user());

        return $this->success(new SchoolClassResource($updated), __('Class updated successfully.'));
    }

    public function reorder(ReorderSchoolClassesRequest $request): JsonResponse
    {
        $this->academicService->reorderClasses($request->validated('ordered_ids'), $request->user());

        return $this->success(null, __('Classes reordered successfully.'));
    }

    public function toggleStatus(Request $request, SchoolClass $schoolClass): JsonResponse
    {
        $this->authorize('update', $schoolClass);

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $updated = $this->academicService->setClassActive($schoolClass, (bool) $validated['is_active'], $request->user());

        return $this->success(new SchoolClassResource($updated), __('Class status updated.'));
    }
}
