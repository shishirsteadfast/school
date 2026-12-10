<?php

namespace App\Http\Resources\Api\V1;

use App\Models\AdmissionApplication;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AdmissionApplication */
class AdmissionApplicationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'application_no' => $this->application_no,
            'academic_session_id' => $this->academic_session_id,
            'requested_class_id' => $this->requested_class_id,
            'student_name' => $this->student_name,
            'student_name_bn' => $this->student_name_bn,
            'date_of_birth' => $this->date_of_birth?->toDateString(),
            'gender' => $this->gender,
            'student_phone' => $this->student_phone,
            'guardian_name' => $this->guardian_name,
            'guardian_name_bn' => $this->guardian_name_bn,
            'guardian_relationship' => $this->guardian_relationship,
            'guardian_phone' => $this->guardian_phone,
            'guardian_email' => $this->guardian_email,
            'address' => $this->address,
            'previous_school' => $this->previous_school,
            'extra_data' => $this->extra_data,
            'declaration_accepted' => $this->declaration_accepted,
            'status' => $this->status,
            'internal_notes' => $this->when($request->user()?->can('admissions.view'), $this->internal_notes),
            'rejection_reason' => $this->rejection_reason,
            'admission_fee_status' => $this->admission_fee_status,
            'approved_student_id' => $this->approved_student_id,
            'approved_at' => $this->approved_at?->toIso8601String(),
            'rejected_at' => $this->rejected_at?->toIso8601String(),
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'academic_session' => new AcademicSessionResource($this->whenLoaded('academicSession')),
            'requested_class' => new SchoolClassResource($this->whenLoaded('requestedClass')),
            'approved_student' => new StudentResource($this->whenLoaded('approvedStudent')),
            'documents' => $this->whenLoaded('documents'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
