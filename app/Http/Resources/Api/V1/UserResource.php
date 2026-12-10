<?php

namespace App\Http\Resources\Api\V1;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'name_bn' => $this->name_bn,
            'phone' => $this->phone,
            'email' => $this->email,
            'login_id' => $this->login_id,
            'is_active' => $this->is_active,
            'must_change_password' => $this->must_change_password,
            'last_login_at' => $this->last_login_at?->toIso8601String(),
            'roles' => $this->whenLoaded('roles', fn () => $this->roles->pluck('name')->values()->all(), []),
            'permissions' => $this->when(
                $request->user()?->id === $this->id || $request->user()?->can('users.view'),
                fn () => $this->getAllPermissions()->pluck('name')->values()->all()
            ),
            'teacher_profile' => new TeacherProfileResource($this->whenLoaded('teacherProfile')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
