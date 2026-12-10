<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Identity\Services\AuthService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Identity\ChangePasswordRequest;
use App\Http\Requests\Api\V1\Identity\LoginRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AuthService $authService,
    ) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $user = $this->authService->attemptLogin(
            identifier: $request->string('identifier')->toString(),
            password: $request->string('password')->toString(),
            remember: $request->boolean('remember'),
            request: $request,
        );

        return $this->success(new UserResource($user), __('Logged in successfully.'));
    }

    public function token(LoginRequest $request): JsonResponse
    {
        $user = $this->authService->attemptLogin(
            identifier: $request->string('identifier')->toString(),
            password: $request->string('password')->toString(),
            remember: false,
            request: $request,
        );

        $token = $user->createToken('api-client')->plainTextToken;

        return $this->success([
            'token' => $token,
            'user' => new UserResource($user),
        ], __('API token issued successfully.'));
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user()->load(['roles', 'permissions', 'teacherProfile']);

        return $this->success(new UserResource($user));
    }

    public function logout(Request $request): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user && $request->bearerToken()) {
            $user->currentAccessToken()?->delete();
        }

        $this->authService->logout($user, $request);

        return $this->success(null, __('Logged out successfully.'));
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->authService->changePassword(
            user: $user,
            currentPassword: $request->string('current_password')->toString(),
            newPassword: $request->string('password')->toString(),
        );

        return $this->success(new UserResource($user->fresh(['roles', 'permissions'])), __('Password updated successfully.'));
    }

    public function issueResetToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:120'],
        ]);

        $result = $this->authService->createResetToken(
            identifier: $validated['identifier'],
            actor: $request->user(),
        );

        return $this->success([
            'user_id' => $result['user']->id,
            'phone' => $result['user']->phone,
            'token' => $result['token'],
            'expires_at' => $result['expires_at'],
        ], __('Password reset token generated.'));
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:120'],
            'token' => ['required', 'string', 'max:64'],
            'password' => ['required', 'string', 'confirmed'],
        ]);

        $this->authService->resetPasswordWithToken(
            identifier: $validated['identifier'],
            token: $validated['token'],
            newPassword: $validated['password'],
        );

        return $this->success(null, __('Password has been reset successfully.'));
    }
}
