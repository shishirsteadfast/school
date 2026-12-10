<?php

namespace App\Http\Requests\Api\V1\Academic;

use Illuminate\Foundation\Http\FormRequest;

class ReorderSchoolClassesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('classes.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ordered_ids' => ['required', 'array', 'min:1'],
            'ordered_ids.*' => ['integer', 'exists:school_classes,id'],
        ];
    }
}
