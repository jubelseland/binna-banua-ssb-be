<?php

namespace App\Http\Resources;

use App\Models\TournamentResult;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TournamentResult */
class TournamentResultResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'tournament_id' => (string) $this->tournament_id,
            'tournament' => $this->whenLoaded('tournament', function (): ?array {
                return $this->tournament === null ? null : [
                    'id' => (string) $this->tournament->id,
                    'name' => $this->tournament->name,
                ];
            }),
            'student_id' => (string) $this->student_id,
            'student' => $this->whenLoaded('student', function (): ?array {
                return $this->student === null ? null : [
                    'id' => (string) $this->student->id,
                    'name' => $this->student->name,
                ];
            }),
            'match_date' => $this->formatDate($this->match_date),
            'opponent' => $this->opponent,
            'result' => $this->result,
            'ranking' => $this->ranking,
            'notes' => $this->notes,
        ];
    }

    private function formatDate(mixed $date): ?string
    {
        return $date instanceof DateTimeInterface ? $date->format('Y-m-d') : ($date === null ? null : (string) $date);
    }
}
