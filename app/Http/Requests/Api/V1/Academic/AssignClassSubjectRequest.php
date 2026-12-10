<?php

namespace App\Http\Requests\Api\V1\Academic;

use Illuminate\Foundation\Http\FormRequest;

class AssignClassSubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('subjects.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'academic_session_id' => ['required', 'integer', 'exists:academic_sessions,id'],
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'is_optional' => ['sometimes', 'boolean'],
            'default_full_marks' => ['nullable', 'numeric', 'min:1', 'max:1000'],
            'default_pass_marks' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
