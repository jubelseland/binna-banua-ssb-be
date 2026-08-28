<?php

namespace App\Http\Resources;

use App\Models\SquadPromotionRun;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SquadPromotionRun */
class SquadPromotionRunResource extends JsonResource
{
    use FormatsResourceDate;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'tenant_id' => (string) $this->tenant_id,
            'training_period_id' => (string) $this->training_period_id,
            'idempotency_key' => $this->idempotency_key,
            'effective_date' => $this->formatDate($this->effective_date),
            'promoted_count' => $this->promoted_count,
            'summary' => $this->summary,
        ];
    }
}
