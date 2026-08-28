<?php

namespace App\Http\Resources;

use App\Models\AgeGroup;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AgeGroup */
class AgeGroupResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'tenant_id' => (string) $this->tenant_id,
            'code' => $this->code,
            'name' => $this->name,
            'min_birth_year' => $this->min_birth_year,
            'max_birth_year' => $this->max_birth_year,
            'is_active' => $this->is_active,
        ];
    }
}
