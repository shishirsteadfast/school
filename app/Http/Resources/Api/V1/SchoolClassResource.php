<?php

namespace App\Http\Resources\Api\V1;

use App\Models\SchoolClass;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SchoolClass */
class SchoolClassResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'name_bn' => $this->name_bn,
            'code' => $this->code,
            'sequence' => $this->sequence,
            'level_category' => $this->level_category,
            'description' => $this->description,
            'capacity' => $this->capacity,
            'is_active' => $this->is_active,
            'sections' => SectionResource::collection($this->whenLoaded('sections')),
        ];
    }
}
