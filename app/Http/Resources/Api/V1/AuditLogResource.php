<?php

namespace App\Http\Resources\Api\V1;

use App\Domains\Audit\Services\AuditLogPresenter;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AuditLog */
class AuditLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $presentation = $this->presentation ?? app(AuditLogPresenter::class)->present($this->resource);

        return [
            'id' => $this->id,
            'event' => $this->event,
            'title' => $presentation['title'],
            'title_bn' => $presentation['title_bn'],
            'detail' => $presentation['detail'],
            'detail_bn' => $presentation['detail_bn'],
            'actor_label' => $presentation['actor_label'],
            'actor_label_bn' => $presentation['actor_label_bn'],
            'tone' => $presentation['tone'],
            'actor' => $this->whenLoaded('actor', fn () => $this->actor ? [
                'id' => $this->actor->id,
                'name' => $this->actor->name,
                'name_bn' => $this->actor->name_bn,
                'phone' => $this->actor->phone,
            ] : null),
            'auditable_type' => $this->auditable_type,
            'auditable_id' => $this->auditable_id,
            'old_values' => $this->old_values,
            'new_values' => $this->new_values,
            'reason' => $this->reason,
            'ip_address' => $this->ip_address,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
