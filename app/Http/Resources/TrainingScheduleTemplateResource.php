<?php

namespace App\Http\Resources;

use App\Models\TrainingScheduleTemplate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TrainingScheduleTemplate */
class TrainingScheduleTemplateResource extends JsonResource
{
    use FormatsResourceDate;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'tenant_id' => (string) $this->tenant_id,
            'training_period_id' => (string) $this->training_period_id,
            'squad_id' => (string) $this->squad_id,
            'coach_profile_id' => (string) $this->coach_profile_id,
            'day_of_week' => $this->day_of_week,
            'start_time' => $this->formatTime($this->start_time),
            'end_time' => $this->formatTime($this->end_time),
            'location' => $this->location,
            'starts_on' => $this->formatDate($this->starts_on),
            'ends_on' => $this->formatDate($this->ends_on),
            'is_active' => $this->is_active,
            'squad' => SquadResource::make($this->whenLoaded('squad')),
            'coach_profile' => CoachProfileResource::make($this->whenLoaded('coachProfile')),
            'training_period' => TrainingPeriodResource::make($this->whenLoaded('trainingPeriod')),
        ];
    }
}
