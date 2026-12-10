<?php

namespace App\Http\Requests\Api\V1\Admission;

use Illuminate\Foundation\Http\FormRequest;

class ApproveAdmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('admissions.approve') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'academic_session_id' => ['nullable', 'integer', 'exists:academic_sessions,id'],
            'school_class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'class_roll' => ['nullable', 'integer', 'min:1'],
            'existing_student_id' => ['nullable', 'integer', 'exists:students,id'],
            'internal_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
