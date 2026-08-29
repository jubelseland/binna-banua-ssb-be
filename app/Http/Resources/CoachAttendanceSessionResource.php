<?php

namespace App\Http\Resources;

use App\Models\TrainingSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TrainingSession */
class CoachAttendanceSessionResource extends JsonResource
{
    use FormatsResourceDate;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'tenant_id' => (string) $this->tenant_id,
            'squad_id' => (string) $this->squad_id,
            'coach_profile_id' => $this->coach_profile_id !== null ? (string) $this->coach_profile_id : null,
            'session_date' => $this->formatDate($this->session_date),
            'start_time' => $this->formatTime($this->start_time),
            'end_time' => $this->formatTime($this->end_time),
            'location' => $this->location,
            'status' => $this->status,
            'roster_count' => (int) ($this->roster_count ?? 0),
            'recorded_count' => (int) ($this->recorded_count ?? 0),
            'squad' => SquadResource::make($this->whenLoaded('squad')),
        ];
    }
}
