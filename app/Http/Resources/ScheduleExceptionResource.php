<?php

namespace App\Http\Resources;

use App\Models\ScheduleException;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ScheduleException */
class ScheduleExceptionResource extends JsonResource
{
    use FormatsResourceDate;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'tenant_id' => (string) $this->tenant_id,
            'type' => $this->type,
            'schedule_template_id' => $this->schedule_template_id !== null ? (string) $this->schedule_template_id : null,
            'training_session_id' => $this->training_session_id !== null ? (string) $this->training_session_id : null,
            'squad_id' => $this->squad_id !== null ? (string) $this->squad_id : null,
            'coach_profile_id' => $this->coach_profile_id !== null ? (string) $this->coach_profile_id : null,
            'applies_on' => $this->formatDate($this->applies_on),
            'start_time' => $this->formatTime($this->start_time),
            'end_time' => $this->formatTime($this->end_time),
            'location' => $this->location,
            'status' => $this->status,
            'notes' => $this->notes,
        ];
    }
}
