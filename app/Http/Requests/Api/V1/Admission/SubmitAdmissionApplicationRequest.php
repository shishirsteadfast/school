<?php

namespace App\Http\Requests\Api\V1\Admission;

use App\Domains\Settings\Services\SchoolSettingsService;
use Illuminate\Foundation\Http\FormRequest;

class SubmitAdmissionApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $fields = app(SchoolSettingsService::class)->get('admissions.form_fields', []);

        $rule = function (string $key, array $baseRules, bool $defaultRequired = false) use ($fields): array {
            $cfg = $fields[$key] ?? ['enabled' => true, 'required' => $defaultRequired];
            if (! ($cfg['enabled'] ?? true)) {
                return ['nullable'];
            }

            $prefix = ($cfg['required'] ?? $defaultRequired) ? 'required' : 'nullable';

            return array_merge([$prefix], $baseRules);
        };

        return [
            'academic_session_id' => ['nullable', 'integer', 'exists:academic_sessions,id'],
            'requested_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'student_name' => ['required', 'string', 'max:255'],
            'student_name_bn' => $rule('student_name_bn', ['string', 'max:255'], true),
            'date_of_birth' => $rule('date_of_birth', ['date'], true),
            'gender' => $rule('gender', ['string', 'max:32'], true),
            'student_phone' => ['nullable', 'string', 'max:30'],
            'guardian_name' => $rule('guardian_name', ['string', 'max:255'], true),
            'guardian_name_bn' => ['nullable', 'string', 'max:255'],
            'guardian_relationship' => $rule('guardian_relationship', ['string', 'max:64'], true),
            'guardian_phone' => ['required', 'string', 'max:30'],
            'guardian_email' => ['nullable', 'email', 'max:255'],
            'address' => $rule('address', ['string', 'max:1000'], true),
            'previous_school' => $rule('previous_school', ['string', 'max:255'], false),
            'photo' => $rule('photo', ['file', 'mimes:jpg,jpeg,png,webp', 'max:2048'], false),
            'documents' => ['nullable', 'array', 'max:5'],
            'documents.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
            'document_types' => ['nullable', 'array'],
            'document_types.*' => ['string', 'max:64'],
            'extra_data' => ['nullable', 'array'],
            'declaration_accepted' => ['required', 'accepted'],
            'is_draft' => ['sometimes', 'boolean'],
        ];
    }
}
