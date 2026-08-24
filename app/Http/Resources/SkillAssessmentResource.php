<?php

namespace App\Http\Resources;

use App\Models\SkillAssessment;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SkillAssessment */
class SkillAssessmentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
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
            'coach_id' => (string) $this->coach_id,
            'coach' => $this->whenLoaded('coach', function (): ?array {
                if ($this->coach === null) {
                    return null;
                }

                return [
                    'id' => (string) $this->coach->id,
                    'name' => $this->coach->name,
                ];
            }),
            'assessment_date' => $this->formatDate($this->assessment_date),
            'category' => $this->category,
            'score' => (int) $this->score,
            'notes' => $this->notes,
        ];
    }

    private function formatDate(mixed $date): ?string
    {
        if ($date === null) {
            return null;
        }

        return $date instanceof DateTimeInterface ? $date->format('Y-m-d') : (string) $date;
    }
}
