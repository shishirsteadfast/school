<?php

namespace App\Domains\Identity\Services;

use App\Domains\Audit\Services\AuditLogger;
use App\Exceptions\DomainException;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleManagementService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  list<string>  $permissions
     */
    public function createRole(string $name, array $permissions, User $actor): Role
    {
        return DB::transaction(function () use ($name, $permissions, $actor) {
            if (Role::query()->where('name', $name)->where('guard_name', 'web')->exists()) {
                throw new DomainException(__('A role with this name already exists.'), 'ROLE_EXISTS', 422);
            }

            $role = Role::create(['name' => $name, 'guard_name' => 'web']);
            $validPermissions = Permission::query()->whereIn('name', $permissions)->pluck('name')->all();
            $role->syncPermissions($validPermissions);

            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $this->auditLogger->log(
                event: 'role.created',
                actor: $actor,
                auditable: $role,
                newValues: ['name' => $role->name, 'permissions' => $validPermissions],
            );

            return $role->load('permissions');
        });
    }

    /**
     * @param  list<string>  $permissions
     */
    public function updateRole(Role $role, string $name, array $permissions, User $actor): Role
    {
        if ($role->name === 'Super Admin' && $name !== 'Super Admin') {
            throw new DomainException(__('The Super Admin role cannot be renamed.'), 'PROTECTED_ROLE', 422);
        }

        return DB::transaction(function () use ($role, $name, $permissions, $actor) {
            $oldValues = [
                'name' => $role->name,
                'permissions' => $role->permissions()->pluck('name')->all(),
            ];

            if ($role->name !== 'Super Admin') {
                $role->update(['name' => $name]);
            }

            $validPermissions = $role->name === 'Super Admin'
                ? PermissionCatalog::all()
                : Permission::query()->whereIn('name', $permissions)->pluck('name')->all();

            $role->syncPermissions($validPermissions);
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $this->auditLogger->log(
                event: 'role.updated',
                actor: $actor,
                auditable: $role,
                oldValues: $oldValues,
                newValues: ['name' => $role->name, 'permissions' => $validPermissions],
            );

            return $role->load('permissions');
        });
    }
}
