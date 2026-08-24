<?php

namespace App\Http\Resources;

use App\Models\Tournament;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Tournament */
class TournamentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'parent_tournament_id' => $this->parent_tournament_id === null ? null : (string) $this->parent_tournament_id,
            'parent_tournament' => $this->whenLoaded('parentTournament', function (): ?array {
                return $this->parentTournament === null ? null : [
                    'id' => (string) $this->parentTournament->id,
                    'name' => $this->parentTournament->name,
                ];
            }),
            'name' => $this->name,
            'location' => $this->location,
            'age_category' => $this->age_category,
            'start_date' => $this->formatDate($this->start_date),
            'end_date' => $this->formatDate($this->end_date),
            'description' => $this->description,
            'external_source' => $this->external_source,
            'status' => $this->status,
            'participants' => TournamentParticipantResource::collection($this->whenLoaded('participants')),
        ];
    }

    private function formatDate(mixed $date): ?string
    {
        return $date instanceof DateTimeInterface ? $date->format('Y-m-d') : ($date === null ? null : (string) $date);
    }
}
