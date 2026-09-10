<?php

namespace App\Http\Resources;

use App\Models\Notification;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Notification */
class NotificationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'type' => $this->type,
            'title' => $this->title,
            'message' => $this->message,
            'data' => $this->data,
            'status' => $this->status,
            'read_at' => $this->read_at instanceof DateTimeInterface ? $this->read_at->toISOString() : null,
            'created_at' => $this->created_at instanceof DateTimeInterface ? $this->created_at->toISOString() : null,
        ];
    }
}
