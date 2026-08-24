<?php

namespace App\Http\Resources;

use App\Models\Schedule;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Schedule
 */
class ScheduleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'batch_id' => (string) $this->batch_id,
            'batch' => $this->whenLoaded('batch', function (): ?array {
                if ($this->batch === null) {
                    return null;
                }

                return [
                    'id' => (string) $this->batch->id,
                    'name' => $this->batch->name,
                    'age_category' => (string) $this->batch->getRawOriginal('age_category'),
                ];
            }),
            'coach_id' => $this->coach_id === null ? null : (string) $this->coach_id,
            'coach' => $this->whenLoaded('coach', function (): ?array {
                if ($this->coach === null) {
                    return null;
                }

                return [
                    'id' => (string) $this->coach->id,
                    'name' => $this->coach->name,
                ];
            }),
            'session_date' => $this->formatDate($this->session_date),
            'start_time' => $this->formatTime($this->start_time),
            'end_time' => $this->formatTime($this->end_time),
            'location' => $this->location,
            'notes' => $this->notes,
        ];
    }

    private function formatDate(mixed $date): ?string
    {
        if ($date === null) {
            return null;
        }

        if ($date instanceof DateTimeInterface) {
            return $date->format('Y-m-d');
        }

        return (string) $date;
    }

    private function formatTime(mixed $time): ?string
    {
        if ($time === null) {
            return null;
        }

        if ($time instanceof DateTimeInterface) {
            return $time->format('H:i:s');
        }

        return (string) $time;
    }
}
