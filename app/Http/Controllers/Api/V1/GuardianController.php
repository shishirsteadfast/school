<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\GuardianResource;
use App\Models\Guardian;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GuardianController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Guardian::class);

        $search = trim((string) $request->query('search', ''));

        $guardians = Guardian::query()
            ->with(['students'])
            ->when($search !== '', function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('name_bn', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            })
            ->orderByDesc('id')
            ->paginate(min((int) $request->query('per_page', 15), 100));

        return $this->success(GuardianResource::collection($guardians));
    }

    public function show(Guardian $guardian): JsonResponse
    {
        $this->authorize('view', $guardian);

        $guardian->load(['students' => function ($q): void {
            $q->wherePivot('is_verified', true)->with(['activeEnrollment.schoolClass', 'activeEnrollment.section']);
        }]);

        return $this->success(new GuardianResource($guardian));
    }
}
