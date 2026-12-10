<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Guardian;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Guardian */
class GuardianResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'name' => $this->name,
            'name_bn' => $this->name_bn,
            'phone' => $this->phone,
            'email' => $this->email,
            'occupation' => $this->occupation,
            'nid_number' => $this->when($request->user()?->can('guardians.view'), $this->nid_number),
            'address' => $this->address,
            'is_active' => $this->is_active,
            'pivot' => $this->whenPivotLoaded('student_guardian', fn () => [
                'relationship' => $this->pivot->relationship,
                'is_primary' => (bool) $this->pivot->is_primary,
                'is_verified' => (bool) $this->pivot->is_verified,
                'verified_at' => $this->pivot->verified_at,
            ]),
            'students' => StudentResource::collection($this->whenLoaded('students')),
        ];
    }
}
