<?php

namespace App\Http\Resources;

use App\Models\Batch;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Batch
 */
class BatchResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'tenant_id' => (string) $this->tenant_id,
            'coach_id' => $this->coach_id === null ? null : (string) $this->coach_id,
            'name' => $this->name,
            'age_category' => $this->getRawOriginal('age_category'),
            'description' => $this->description,
            'coach' => $this->whenLoaded('coach', function (): ?array {
                if ($this->coach === null) {
                    return null;
                }

                return [
                    'id' => (string) $this->coach->id,
                    'name' => $this->coach->name,
                ];
            }),
        ];
    }
}
