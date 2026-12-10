<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Section;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Section */
class SectionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'school_class_id' => $this->school_class_id,
            'academic_session_id' => $this->academic_session_id,
            'name' => $this->name,
            'name_bn' => $this->name_bn,
            'code' => $this->code,
            'capacity' => $this->capacity,
            'is_active' => $this->is_active,
            'school_class' => new SchoolClassResource($this->whenLoaded('schoolClass')),
            'academic_session' => new AcademicSessionResource($this->whenLoaded('academicSession')),
        ];
    }
}
