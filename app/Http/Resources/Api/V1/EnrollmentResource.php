<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Enrollment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Enrollment */
class EnrollmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'student_id' => $this->student_id,
            'academic_session_id' => $this->academic_session_id,
            'school_class_id' => $this->school_class_id,
            'section_id' => $this->section_id,
            'class_roll' => $this->class_roll,
            'status' => $this->status,
            'enrollment_date' => $this->enrollment_date?->toDateString(),
            'source_type' => $this->source_type,
            'remarks' => $this->remarks,
            'student' => new StudentResource($this->whenLoaded('student')),
            'academic_session' => new AcademicSessionResource($this->whenLoaded('academicSession')),
            'school_class' => new SchoolClassResource($this->whenLoaded('schoolClass')),
            'section' => new SectionResource($this->whenLoaded('section')),
        ];
    }
}
