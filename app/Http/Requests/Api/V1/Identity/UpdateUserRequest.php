<?php

namespace App\Http\Requests\Api\V1\Identity;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('users.update') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User|null $target */
        $target = $this->route('user');
        $targetId = $target?->id;

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'name_bn' => ['nullable', 'string', 'max:255'],
            'phone' => ['sometimes', 'required', 'string', 'max:30', Rule::unique('users', 'phone')->ignore($targetId)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($targetId)],
            'login_id' => ['nullable', 'string', 'max:64', Rule::unique('users', 'login_id')->ignore($targetId)],
            'roles' => ['sometimes', 'array', 'min:1'],
            'roles.*' => ['string', Rule::exists('roles', 'name')],
        ];
    }
}
