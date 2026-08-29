<?php

namespace App\Http\Resources;

use App\Models\RegistrationDocument;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin RegistrationDocument */
class RegistrationDocumentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'document_type' => $this->document_type,
            'original_name' => $this->original_name,
            'mime_type' => $this->mime_type,
            'size' => $this->size,
            'verification_status' => $this->verification_status,
            'verification_notes' => $this->verification_notes,
            'verified_by' => $this->verified_by === null ? null : (string) $this->verified_by,
            'verified_at' => $this->verified_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
