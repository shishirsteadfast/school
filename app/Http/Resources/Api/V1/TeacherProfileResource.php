<?php

namespace App\Http\Resources\Api\V1;

use App\Models\TeacherProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TeacherProfile */
class TeacherProfileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'employee_code' => $this->employee_code,
            'designation' => $this->designation,
            'designation_bn' => $this->designation_bn,
            'qualification' => $this->qualification,
            'specialization' => $this->specialization,
            'joining_date' => $this->joining_date?->toDateString(),
            'bio' => $this->bio,
            'bio_bn' => $this->bio_bn,
            'photo_path' => $this->photo_path,
            'show_on_public_directory' => $this->show_on_public_directory,
            'display_order' => $this->display_order,
            'is_active' => $this->is_active,
            'user' => new UserResource($this->whenLoaded('user')),
        ];
    }
}
