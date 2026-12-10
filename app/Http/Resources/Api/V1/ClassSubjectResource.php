<?php

namespace App\Http\Resources\Api\V1;

use App\Models\ClassSubject;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ClassSubject */
class ClassSubjectResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'academic_session_id' => $this->academic_session_id,
            'school_class_id' => $this->school_class_id,
            'subject_id' => $this->subject_id,
            'is_optional' => $this->is_optional,
            'default_full_marks' => $this->default_full_marks,
            'default_pass_marks' => $this->default_pass_marks,
            'is_active' => $this->is_active,
            'academic_session' => new AcademicSessionResource($this->whenLoaded('academicSession')),
            'school_class' => new SchoolClassResource($this->whenLoaded('schoolClass')),
            'subject' => new SubjectResource($this->whenLoaded('subject')),
        ];
    }
}
