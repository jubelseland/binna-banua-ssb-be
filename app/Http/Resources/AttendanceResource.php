<?php

namespace App\Http\Resources;

use App\Models\Attendance;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Attendance
 */
class AttendanceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'schedule_id' => (string) $this->schedule_id,
            'student_id' => (string) $this->student_id,
            'student' => $this->whenLoaded('student', function (): ?array {
                if ($this->student === null) {
                    return null;
                }

                return [
                    'id' => (string) $this->student->id,
                    'name' => $this->student->name,
                ];
            }),
            'status' => $this->status,
            'note' => $this->note,
            'recorded_by' => (string) $this->recorded_by,
            'recorder' => $this->whenLoaded('recorder', function (): ?array {
                if ($this->recorder === null) {
                    return null;
                }

                return [
                    'id' => (string) $this->recorder->id,
                    'name' => $this->recorder->name,
                ];
            }),
            'recorded_at' => $this->formatTimestamp($this->recorded_at),
            'schedule' => $this->whenLoaded('schedule', function (): ?array {
                if ($this->schedule === null) {
                    return null;
                }

                return [
                    'id' => (string) $this->schedule->id,
                    'session_date' => $this->formatDate($this->schedule->session_date),
                    'start_time' => $this->formatTime($this->schedule->start_time),
                    'end_time' => $this->formatTime($this->schedule->end_time),
                    'location' => $this->schedule->location,
                ];
            }),
        ];
    }

    private function formatTimestamp(mixed $timestamp): ?string
    {
        if ($timestamp === null) {
            return null;
        }

        if ($timestamp instanceof DateTimeInterface) {
            return $timestamp->format(DateTimeInterface::ATOM);
        }

        return (string) $timestamp;
    }

    private function formatDate(mixed $date): ?string
    {
        if ($date === null) {
            return null;
        }

        return $date instanceof DateTimeInterface ? $date->format('Y-m-d') : (string) $date;
    }

    private function formatTime(mixed $time): ?string
    {
        if ($time === null) {
            return null;
        }

        return $time instanceof DateTimeInterface ? $time->format('H:i:s') : (string) $time;
    }
}
