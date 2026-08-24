<?php

namespace App\Http\Resources;

use App\Models\TournamentParticipant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TournamentParticipant */
class TournamentParticipantResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'tournament_id' => (string) $this->tournament_id,
            'student_id' => (string) $this->student_id,
            'student' => $this->whenLoaded('student', function (): ?array {
                return $this->student === null ? null : [
                    'id' => (string) $this->student->id,
                    'name' => $this->student->name,
                ];
            }),
            'team_name' => $this->team_name,
        ];
    }
}
