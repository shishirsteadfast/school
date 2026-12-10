<?php

namespace App\Http\Requests\Api\V1\Academic;

use Illuminate\Foundation\Http\FormRequest;

class UpsertTeacherProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('teachers.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'employee_code' => ['nullable', 'string', 'max:32'],
            'designation' => ['required', 'string', 'max:120'],
            'designation_bn' => ['nullable', 'string', 'max:120'],
            'qualification' => ['nullable', 'string', 'max:255'],
            'specialization' => ['nullable', 'string', 'max:255'],
            'joining_date' => ['nullable', 'date'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'bio_bn' => ['nullable', 'string', 'max:2000'],
            'show_on_public_directory' => ['sometimes', 'boolean'],
            'display_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
