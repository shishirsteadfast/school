<?php

namespace App\Http\Requests\Api\V1\Student;

use Illuminate\Foundation\Http\FormRequest;

class StoreStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('students.create') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'academic_session_id' => ['required', 'integer', 'exists:academic_sessions,id'],
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'class_roll' => ['nullable', 'integer', 'min:1'],
            'admission_roll' => ['nullable', 'string', 'max:64', 'unique:students,admission_roll'],
            'form_number' => ['nullable', 'string', 'max:64', 'unique:students,form_number'],
            'name' => ['required', 'string', 'max:255'],
            'name_bn' => ['nullable', 'string', 'max:255'],
            'birth_registration_no' => ['nullable', 'string', 'max:64'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'string', 'max:32'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'blood_group' => ['nullable', 'string', 'max:16'],
            'admission_date' => ['nullable', 'date'],
            'restricted_notes' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],

            'father_name' => ['nullable', 'string', 'max:255'],
            'father_name_bn' => ['nullable', 'string', 'max:255'],
            'father_occupation' => ['nullable', 'string', 'max:120'],
            'father_nid' => ['nullable', 'string', 'max:50'],
            'father_phone' => ['nullable', 'string', 'max:30'],
            'father_alt_phone' => ['nullable', 'string', 'max:30'],
            'father_village' => ['nullable', 'string', 'max:150'],
            'father_post_office' => ['nullable', 'string', 'max:150'],
            'father_upazila' => ['nullable', 'string', 'max:150'],
            'father_district' => ['nullable', 'string', 'max:150'],

            'mother_name' => ['nullable', 'string', 'max:255'],
            'mother_name_bn' => ['nullable', 'string', 'max:255'],
            'mother_occupation' => ['nullable', 'string', 'max:120'],
            'mother_nid' => ['nullable', 'string', 'max:50'],
            'mother_phone' => ['nullable', 'string', 'max:30'],
            'mother_alt_phone' => ['nullable', 'string', 'max:30'],
            'mother_village' => ['nullable', 'string', 'max:150'],
            'mother_post_office' => ['nullable', 'string', 'max:150'],
            'mother_upazila' => ['nullable', 'string', 'max:150'],
            'mother_district' => ['nullable', 'string', 'max:150'],

            'previous_school' => ['nullable', 'string', 'max:255'],
            'previous_result' => ['nullable', 'string', 'max:120'],
            'tc_number_date' => ['nullable', 'string', 'max:120'],
            'student_signature' => ['nullable', 'string', 'max:150'],
            'guardian_signature' => ['nullable', 'string', 'max:150'],

            'primary_guardian' => ['nullable', 'in:father,mother,other'],
            'guardian_name' => ['required_without_all:father_name,father_name_bn,mother_name,mother_name_bn', 'nullable', 'string', 'max:255'],
            'guardian_name_bn' => ['nullable', 'string', 'max:255'],
            'guardian_phone' => ['required_without_all:father_phone,mother_phone', 'nullable', 'string', 'max:30'],
            'guardian_email' => ['nullable', 'email', 'max:255'],
            'guardian_relationship' => ['nullable', 'string', 'max:64'],
        ];
    }
}
