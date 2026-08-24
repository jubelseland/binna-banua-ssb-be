<?php

namespace App\Http\Resources;

use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Notifications\DatabaseNotification;

/** @mixin DatabaseNotification */
class NotificationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'type' => $this->data['type'] ?? $this->type,
            'title' => $this->data['title'] ?? null,
            'message' => $this->data['message'] ?? null,
            'data' => $this->data,
            'read_at' => $this->read_at instanceof DateTimeInterface ? $this->read_at->toISOString() : null,
            'created_at' => $this->created_at instanceof DateTimeInterface ? $this->created_at->toISOString() : null,
        ];
    }
}
