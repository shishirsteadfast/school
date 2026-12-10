<?php

namespace App\Domains\Identity\Services;

use App\Domains\Audit\Services\AuditLogger;
use App\Exceptions\DomainException;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class UserManagementService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly AuthService $authService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $roles
     */
    public function createUser(array $data, array $roles, User $actor): User
    {
        $plainPassword = $data['password'] ?? Str::password(10, symbols: false);
        $this->authService->validatePasswordPolicy($plainPassword);
        $mustChange = (bool) ($data['must_change_password'] ?? empty($data['password']));

        return DB::transaction(function () use ($data, $roles, $actor, $plainPassword, $mustChange) {
            $user = User::create([
                'name' => $data['name'],
                'name_bn' => $data['name_bn'] ?? null,
                'phone' => $data['phone'],
                'email' => ! empty($data['email']) ? $data['email'] : null,
                'login_id' => ! empty($data['login_id']) ? $data['login_id'] : null,
                'password' => Hash::make($plainPassword),
                'is_active' => $data['is_active'] ?? true,
                'must_change_password' => $mustChange,
                'temporary_password_encrypted' => $mustChange ? $plainPassword : null,
            ]);

            if ($roles !== []) {
                $this->syncRolesSafely($user, $roles, $actor);
            }

            $this->auditLogger->log(
                event: 'user.created',
                actor: $actor,
                auditable: $user,
                newValues: [
                    'name' => $user->name,
                    'phone' => $user->phone,
                    'email' => $user->email,
                    'roles' => $roles,
                    'is_active' => $user->is_active,
                ],
            );

            return $user->load(['roles', 'permissions']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>|null  $roles
     */
    public function updateUser(User $target, array $data, ?array $roles, User $actor): User
    {
        return DB::transaction(function () use ($target, $data, $roles, $actor) {
            $oldValues = [
                'name' => $target->name,
                'name_bn' => $target->name_bn,
                'phone' => $target->phone,
                'email' => $target->email,
                'login_id' => $target->login_id,
                'roles' => $target->getRoleNames()->values()->all(),
            ];

            $target->fill([
                'name' => $data['name'] ?? $target->name,
                'name_bn' => array_key_exists('name_bn', $data) ? $data['name_bn'] : $target->name_bn,
                'phone' => $data['phone'] ?? $target->phone,
                'email' => array_key_exists('email', $data) ? ($data['email'] ?: null) : $target->email,
                'login_id' => array_key_exists('login_id', $data) ? ($data['login_id'] ?: null) : $target->login_id,
            ])->save();

            if ($roles !== null) {
                $this->syncRolesSafely($target, $roles, $actor);
            }

            $this->auditLogger->log(
                event: 'user.updated',
                actor: $actor,
                auditable: $target,
                oldValues: $oldValues,
                newValues: [
                    'name' => $target->name,
                    'name_bn' => $target->name_bn,
                    'phone' => $target->phone,
                    'email' => $target->email,
                    'login_id' => $target->login_id,
                    'roles' => $target->getRoleNames()->values()->all(),
                ],
            );

            return $target->load(['roles', 'permissions']);
        });
    }

    public function setActiveStatus(User $target, bool $isActive, User $actor, ?string $reason = null): User
    {
        if (! $isActive && $target->id === $actor->id) {
            throw new DomainException(__('You cannot deactivate your own account.'), 'CANNOT_DEACTIVATE_SELF', 422);
        }

        if (! $isActive && $target->hasRole('Super Admin')) {
            $activeSuperAdmins = User::role('Super Admin')->where('is_active', true)->count();
            if ($activeSuperAdmins <= 1) {
                throw new DomainException(__('At least one active Super Admin must remain.'), 'LAST_SUPER_ADMIN', 422);
            }
        }

        $oldStatus = $target->is_active;
        $target->forceFill(['is_active' => $isActive])->save();

        if (! $isActive) {
            $target->tokens()->delete();
        }

        $this->auditLogger->log(
            event: $isActive ? 'user.activated' : 'user.deactivated',
            actor: $actor,
            auditable: $target,
            oldValues: ['is_active' => $oldStatus],
            newValues: ['is_active' => $isActive],
            reason: $reason,
        );

        return $target->fresh(['roles', 'permissions']);
    }

    public function resetTemporaryPassword(User $target, User $actor, ?string $customPassword = null): string
    {
        $plain = $customPassword ?: Str::password(10, symbols: false);
        $this->authService->validatePasswordPolicy($plain);

        $target->forceFill([
            'password' => Hash::make($plain),
            'must_change_password' => true,
            'temporary_password_encrypted' => $plain,
        ])->save();

        $this->auditLogger->log(
            event: 'user.temporary_password_issued',
            actor: $actor,
            auditable: $target,
        );

        return $plain;
    }

    /**
     * @param  list<string>  $roles
     */
    private function syncRolesSafely(User $target, array $roles, User $actor): void
    {
        if (in_array('Super Admin', $roles, true) && ! $actor->hasRole('Super Admin')) {
            throw new DomainException(__('Only a Super Admin can assign the Super Admin role.'), 'FORBIDDEN_ROLE_ASSIGNMENT', 403);
        }

        if ($target->hasRole('Super Admin') && ! in_array('Super Admin', $roles, true)) {
            $activeSuperAdmins = User::role('Super Admin')->where('is_active', true)->count();
            if ($activeSuperAdmins <= 1) {
                throw new DomainException(__('Cannot remove Super Admin role from the last active Super Admin.'), 'LAST_SUPER_ADMIN', 422);
            }
        }

        $validRoles = Role::query()->whereIn('name', $roles)->pluck('name')->all();
        $target->syncRoles($validRoles);
    }
}
