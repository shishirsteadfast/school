<?php

namespace App\Http\Requests\Api\V1\Student;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransitionStudentStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('students.transfer') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(['applicant', 'active', 'inactive', 'transferred', 'graduated', 'withdrawn'])],
            'reason' => ['required', 'string', 'max:500'],
            'transfer_date' => ['nullable', 'date'],
            'destination_school' => ['nullable', 'string', 'max:255'],
        ];
    }
}
