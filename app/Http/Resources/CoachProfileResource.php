<?php

namespace App\Http\Resources;

use App\Models\CoachProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CoachProfile */
class CoachProfileResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'tenant_id' => (string) $this->tenant_id,
            'employee_id' => (string) $this->employee_id,
            'specialization' => $this->specialization,
            'license_number' => $this->license_number,
            'coaching_notes' => $this->coaching_notes,
            'is_active' => $this->is_active,
            'employee' => EmployeeResource::make($this->whenLoaded('employee')),
        ];
    }
}
