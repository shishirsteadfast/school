<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Audit\Services\AuditLogPresenter;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\AuditLogResource;
use App\Models\AuditLog;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AuditLogPresenter $auditLogPresenter,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $logs = AuditLog::query()
            ->with('actor:id,name,name_bn,phone')
            ->when($request->query('event'), function ($q, $event): void {
                $term = trim((string) $event);
                $q->where(function ($sub) use ($term): void {
                    $sub->where('event', 'like', "%{$term}%")
                        ->orWhere('reason', 'like', "%{$term}%")
                        ->orWhereHas('actor', fn ($aq) => $aq
                            ->where('name', 'like', "%{$term}%")
                            ->orWhere('name_bn', 'like', "%{$term}%"));
                });
            })
            ->when($request->query('actor_id'), fn ($q, $actorId) => $q->where('actor_id', (int) $actorId))
            ->when($request->query('from_date'), fn ($q, $date) => $q->whereDate('created_at', '>=', (string) $date))
            ->when($request->query('to_date'), fn ($q, $date) => $q->whereDate('created_at', '<=', (string) $date))
            ->orderByDesc('id')
            ->paginate(min((int) $request->query('per_page', 20), 100));

        $this->auditLogPresenter->attachPresentations($logs->getCollection());

        return $this->success(AuditLogResource::collection($logs));
    }
}
