<?php

namespace App\Http\Resources;

use App\Models\Announcement;
use App\Support\DocumentStorage;
use App\Support\RichEditorStorage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Announcement */
class AnnouncementResource extends JsonResource
{
    use FormatsResourceDate;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'title' => $this->title,
            'content' => RichEditorStorage::contentForApi($this->content),
            'attachment_path' => DocumentStorage::temporaryUrl($this->attachment_path),
            'published_at' => $this->formatDateTime($this->published_at, $request),
            'expires_at' => $this->formatDateTime($this->expires_at, $request),
        ];
    }
}
