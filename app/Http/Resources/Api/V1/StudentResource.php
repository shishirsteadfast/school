<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Student */
class StudentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'student_id_code' => $this->student_id_code,
            'admission_roll' => $this->admission_roll,
            'form_number' => $this->form_number,
            'name' => $this->name,
            'name_bn' => $this->name_bn,
            'birth_registration_no' => $this->birth_registration_no,
            'date_of_birth' => $this->date_of_birth?->toDateString(),
            'gender' => $this->gender,
            'phone' => $this->phone,
            'email' => $this->email,
            'address' => $this->address,
            'blood_group' => $this->blood_group,
            'admission_date' => $this->admission_date?->toDateString(),
            'status' => $this->status,
            'photo_url' => $this->photo_path ? route('api.v1.students.photo', ['student' => $this->id], false) : null,

            'father_name' => $this->father_name,
            'father_name_bn' => $this->father_name_bn,
            'father_occupation' => $this->father_occupation,
            'father_nid' => $this->father_nid,
            'father_phone' => $this->father_phone,
            'father_alt_phone' => $this->father_alt_phone,
            'father_village' => $this->father_village,
            'father_post_office' => $this->father_post_office,
            'father_upazila' => $this->father_upazila,
            'father_district' => $this->father_district,

            'mother_name' => $this->mother_name,
            'mother_name_bn' => $this->mother_name_bn,
            'mother_occupation' => $this->mother_occupation,
            'mother_nid' => $this->mother_nid,
            'mother_phone' => $this->mother_phone,
            'mother_alt_phone' => $this->mother_alt_phone,
            'mother_village' => $this->mother_village,
            'mother_post_office' => $this->mother_post_office,
            'mother_upazila' => $this->mother_upazila,
            'mother_district' => $this->mother_district,

            'previous_school' => $this->previous_school,
            'previous_result' => $this->previous_result,
            'tc_number_date' => $this->tc_number_date,
            'student_signature' => $this->student_signature,
            'guardian_signature' => $this->guardian_signature,

            'restricted_notes' => $this->when($request->user()?->can('students.view'), $this->restricted_notes),
            'user' => $this->whenLoaded('user', fn () => $this->user ? [
                'id' => $this->user->id,
                'login_id' => $this->user->login_id,
                'phone' => $this->user->phone,
                'email' => $this->user->email,
                'is_active' => $this->user->is_active,
                'must_change_password' => $this->user->must_change_password,
            ] : null),
            'active_enrollment' => new EnrollmentResource($this->whenLoaded('activeEnrollment')),
            'enrollments' => EnrollmentResource::collection($this->whenLoaded('enrollments')),
            'guardians' => GuardianResource::collection($this->whenLoaded('guardians')),
            'documents' => $this->whenLoaded('documents'),
            'status_histories' => $this->whenLoaded('statusHistories'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
