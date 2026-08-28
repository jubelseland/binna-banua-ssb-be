<?php

namespace App\Http\Resources;

use App\Models\CoachSquadAssignment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CoachSquadAssignment */
class CoachSquadAssignmentResource extends JsonResource
{
    use FormatsResourceDate;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'tenant_id' => (string) $this->tenant_id,
            'squad_id' => (string) $this->squad_id,
            'coach_profile_id' => (string) $this->coach_profile_id,
            'assignment_type' => $this->assignment_type,
            'starts_at' => $this->formatDate($this->starts_at),
            'ends_at' => $this->formatDate($this->ends_at),
            'coach_profile' => CoachProfileResource::make($this->whenLoaded('coachProfile')),
        ];
    }
}
