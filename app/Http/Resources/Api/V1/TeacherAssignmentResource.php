<?php

namespace App\Http\Resources\Api\V1;

use App\Models\TeacherAssignment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TeacherAssignment */
class TeacherAssignmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'academic_session_id' => $this->academic_session_id,
            'teacher_id' => $this->teacher_id,
            'school_class_id' => $this->school_class_id,
            'section_id' => $this->section_id,
            'subject_id' => $this->subject_id,
            'is_class_teacher' => $this->is_class_teacher,
            'is_active' => $this->is_active,
            'academic_session' => new AcademicSessionResource($this->whenLoaded('academicSession')),
            'teacher' => new UserResource($this->whenLoaded('teacher')),
            'school_class' => new SchoolClassResource($this->whenLoaded('schoolClass')),
            'section' => new SectionResource($this->whenLoaded('section')),
            'subject' => new SubjectResource($this->whenLoaded('subject')),
        ];
    }
}
