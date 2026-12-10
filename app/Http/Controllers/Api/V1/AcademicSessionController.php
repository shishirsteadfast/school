<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Academic\Services\AcademicSessionService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Academic\StoreAcademicSessionRequest;
use App\Http\Requests\Api\V1\Academic\UpdateAcademicSessionRequest;
use App\Http\Resources\Api\V1\AcademicSessionResource;
use App\Models\AcademicSession;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AcademicSessionController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AcademicSessionService $sessionService,
    ) {}

    public function index(): JsonResponse
    {
        $this->authorize('viewAny', AcademicSession::class);

        $sessions = AcademicSession::query()
            ->orderByDesc('is_current')
            ->orderByDesc('start_date')
            ->get();

        return $this->success(AcademicSessionResource::collection($sessions));
    }

    public function store(StoreAcademicSessionRequest $request): JsonResponse
    {
        $session = $this->sessionService->create($request->validated(), $request->user());

        return $this->success(new AcademicSessionResource($session), __('Academic session created.'), 201);
    }

    public function update(UpdateAcademicSessionRequest $request, AcademicSession $academicSession): JsonResponse
    {
        $this->authorize('update', $academicSession);

        $updated = $this->sessionService->update($academicSession, $request->validated(), $request->user());

        return $this->success(new AcademicSessionResource($updated), __('Academic session updated.'));
    }

    public function activate(Request $request, AcademicSession $academicSession): JsonResponse
    {
        $this->authorize('manage', AcademicSession::class);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $activated = $this->sessionService->activateAsCurrent(
            session: $academicSession,
            actor: $request->user(),
            reason: $validated['reason'] ?? null,
        );

        return $this->success(new AcademicSessionResource($activated), __('Academic session activated as current.'));
    }

    public function close(Request $request, AcademicSession $academicSession): JsonResponse
    {
        $this->authorize('manage', AcademicSession::class);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $closed = $this->sessionService->closeSession(
            session: $academicSession,
            actor: $request->user(),
            reason: $validated['reason'],
        );

        return $this->success(new AcademicSessionResource($closed), __('Academic session closed.'));
    }
}
