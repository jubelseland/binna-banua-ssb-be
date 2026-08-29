<?php

namespace App\Http\Resources;

use App\Models\CalendarEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CalendarEvent */
class CalendarEventResource extends JsonResource
{
    use FormatsResourceDate;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'tenant_id' => (string) $this->tenant_id,
            'squad_id' => $this->squad_id !== null ? (string) $this->squad_id : null,
            'type' => $this->type,
            'title' => $this->title,
            'starts_on' => $this->formatDate($this->starts_on),
            'ends_on' => $this->formatDate($this->ends_on),
            'affects_training' => $this->affects_training,
            'notes' => $this->notes,
        ];
    }
}
