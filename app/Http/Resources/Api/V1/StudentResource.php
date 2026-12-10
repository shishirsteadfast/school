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
            'name' => $this->name,
            'name_bn' => $this->name_bn,
            'date_of_birth' => $this->date_of_birth?->toDateString(),
            'gender' => $this->gender,
            'phone' => $this->phone,
            'email' => $this->email,
            'address' => $this->address,
            'blood_group' => $this->blood_group,
            'admission_date' => $this->admission_date?->toDateString(),
            'status' => $this->status,
            'restricted_notes' => $this->when($request->user()?->can('students.view'), $this->restricted_notes),
            'active_enrollment' => new EnrollmentResource($this->whenLoaded('activeEnrollment')),
            'enrollments' => EnrollmentResource::collection($this->whenLoaded('enrollments')),
            'guardians' => GuardianResource::collection($this->whenLoaded('guardians')),
            'documents' => $this->whenLoaded('documents'),
            'status_histories' => $this->whenLoaded('statusHistories'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
