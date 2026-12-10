<?php

namespace App\Http\Requests\Api\V1\Academic;

use App\Models\AcademicSession;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAcademicSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('sessions.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var AcademicSession|null $session */
        $session = $this->route('academic_session');

        return [
            'name' => ['sometimes', 'required', 'string', 'max:64', Rule::unique('academic_sessions', 'name')->ignore($session?->id)],
            'name_bn' => ['nullable', 'string', 'max:64'],
            'start_date' => ['sometimes', 'required', 'date'],
            'end_date' => ['sometimes', 'required', 'date', 'after:start_date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
