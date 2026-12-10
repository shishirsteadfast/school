<?php

namespace App\Http\Requests\Api\V1\Student;

use Illuminate\Foundation\Http\FormRequest;

class LinkGuardianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('guardians.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'name_bn' => ['nullable', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'occupation' => ['nullable', 'string', 'max:120'],
            'nid_number' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:1000'],
            'relationship' => ['required', 'string', 'max:64'],
            'is_primary' => ['sometimes', 'boolean'],
            'is_verified' => ['sometimes', 'boolean'],
            'create_portal_account' => ['sometimes', 'boolean'],
        ];
    }
}
