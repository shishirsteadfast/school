<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Identity\Services\PermissionCatalog;
use App\Domains\Identity\Services\RoleManagementService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Identity\StoreRoleRequest;
use App\Http\Requests\Api\V1\Identity\UpdateRoleRequest;
use App\Http\Resources\Api\V1\RoleResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly RoleManagementService $roleService,
    ) {}

    public function index(): JsonResponse
    {
        $this->authorize('viewAny', Role::class);

        $roles = Role::query()
            ->with('permissions')
            ->withCount('users')
            ->orderBy('id')
            ->get();

        return $this->success(RoleResource::collection($roles));
    }

    public function permissions(): JsonResponse
    {
        $this->authorize('viewAny', Role::class);

        return $this->success(PermissionCatalog::all());
    }

    public function store(StoreRoleRequest $request): JsonResponse
    {
        $role = $this->roleService->createRole(
            name: $request->string('name')->toString(),
            permissions: $request->validated('permissions'),
            actor: $request->user(),
        );

        return $this->success(new RoleResource($role), __('Role created successfully.'), 201);
    }

    public function update(UpdateRoleRequest $request, Role $role): JsonResponse
    {
        $this->authorize('update', $role);

        $updated = $this->roleService->updateRole(
            role: $role,
            name: $request->string('name')->toString(),
            permissions: $request->validated('permissions'),
            actor: $request->user(),
        );

        return $this->success(new RoleResource($updated), __('Role updated successfully.'));
    }
}
