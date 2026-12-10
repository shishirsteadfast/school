<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Identity\Services\UserManagementService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Identity\StoreUserRequest;
use App\Http\Requests\Api\V1\Identity\UpdateUserRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly UserManagementService $userService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', User::class);

        $search = trim((string) $request->query('search', ''));
        $role = $request->query('role');
        $isActive = $request->query('is_active');

        $users = User::query()
            ->with(['roles', 'teacherProfile'])
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('name_bn', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('login_id', 'like', "%{$search}%");
                });
            })
            ->when($role, fn ($q) => $q->role((string) $role))
            ->when($isActive !== null && $isActive !== '', fn ($q) => $q->where('is_active', filter_var($isActive, FILTER_VALIDATE_BOOLEAN)))
            ->orderByDesc('id')
            ->paginate(min((int) $request->query('per_page', 15), 100));

        return $this->success(UserResource::collection($users));
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = $this->userService->createUser(
            data: $request->validated(),
            roles: $request->validated('roles'),
            actor: $request->user(),
        );

        return $this->success([
            'user' => new UserResource($user),
            'temporary_password' => $user->must_change_password ? $user->temporary_password_encrypted : null,
        ], __('User created successfully.'), 201);
    }

    public function show(User $user): JsonResponse
    {
        $this->authorize('view', $user);

        return $this->success(new UserResource($user->load(['roles', 'permissions', 'teacherProfile'])));
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        $updated = $this->userService->updateUser(
            target: $user,
            data: $request->validated(),
            roles: $request->validated('roles'),
            actor: $request->user(),
        );

        return $this->success(new UserResource($updated), __('User updated successfully.'));
    }

    public function toggleStatus(Request $request, User $user): JsonResponse
    {
        $this->authorize('deactivate', $user);

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $updated = $this->userService->setActiveStatus(
            target: $user,
            isActive: (bool) $validated['is_active'],
            actor: $request->user(),
            reason: $validated['reason'] ?? null,
        );

        return $this->success(new UserResource($updated), __('User status updated.'));
    }

    public function resetTemporaryPassword(Request $request, User $user): JsonResponse
    {
        $this->authorize('update', $user);

        $validated = $request->validate([
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $plain = $this->userService->resetTemporaryPassword(
            target: $user,
            actor: $request->user(),
            customPassword: $validated['password'] ?? null,
        );

        return $this->success([
            'user_id' => $user->id,
            'phone' => $user->phone,
            'temporary_password' => $plain,
        ], __('Temporary password issued.'));
    }
}
