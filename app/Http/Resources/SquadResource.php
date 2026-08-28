<?php

namespace App\Http\Resources;

use App\Models\Squad;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Squad */
class SquadResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'tenant_id' => (string) $this->tenant_id,
            'age_group_id' => (string) $this->age_group_id,
            'training_period_id' => (string) $this->training_period_id,
            'name' => $this->name,
            'capacity' => $this->capacity,
            'status' => $this->status,
            'active_members_count' => $this->whenNotNull($this->active_members_count),
            'age_group' => AgeGroupResource::make($this->whenLoaded('ageGroup')),
            'training_period' => TrainingPeriodResource::make($this->whenLoaded('trainingPeriod')),
            'coach_assignments' => CoachSquadAssignmentResource::collection($this->whenLoaded('coachAssignments')),
        ];
    }
}
