<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Academic\Services\AcademicConfigurationService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Academic\StoreSectionRequest;
use App\Http\Requests\Api\V1\Academic\UpdateSectionRequest;
use App\Http\Resources\Api\V1\SectionResource;
use App\Models\Section;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SectionController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AcademicConfigurationService $academicService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $sections = Section::query()
            ->with(['schoolClass', 'academicSession'])
            ->when($request->query('school_class_id'), fn ($q, $id) => $q->where('school_class_id', (int) $id))
            ->when($request->query('academic_session_id'), function ($q, $sessionId): void {
                $q->where(function ($sub) use ($sessionId): void {
                    $sub->whereNull('academic_session_id')
                        ->orWhere('academic_session_id', (int) $sessionId);
                });
            })
            ->when($request->boolean('only_active'), fn ($q) => $q->where('is_active', true))
            ->orderBy('school_class_id')
            ->orderBy('name')
            ->get();

        return $this->success(SectionResource::collection($sections));
    }

    public function store(StoreSectionRequest $request): JsonResponse
    {
        $section = $this->academicService->createSection($request->validated(), $request->user());

        return $this->success(new SectionResource($section), __('Section created successfully.'), 201);
    }

    public function update(UpdateSectionRequest $request, Section $section): JsonResponse
    {
        $updated = $this->academicService->updateSection($section, $request->validated(), $request->user());

        return $this->success(new SectionResource($updated), __('Section updated successfully.'));
    }
}
