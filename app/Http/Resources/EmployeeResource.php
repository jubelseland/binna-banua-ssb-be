<?php

namespace App\Http\Resources;

use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Employee */
class EmployeeResource extends JsonResource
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
            'user_id' => $this->user_id === null ? null : (string) $this->user_id,
            'employee_number' => $this->employee_number,
            'name' => $this->displayName(),
            'employee_type' => $this->employee_type,
            'phone' => $this->phone,
            'address' => $this->address,
            'birth_date' => $this->birth_date?->format('Y-m-d') ?? $this->date_of_birth?->format('Y-m-d'),
            'join_date' => $this->join_date?->format('Y-m-d') ?? $this->hire_date?->format('Y-m-d'),
            'employment_status' => $this->employment_status ?? ($this->is_active ? 'active' : 'inactive'),
            'is_active' => $this->is_active,
            'user' => UserResource::make($this->whenLoaded('user')),
            'coach_profile' => CoachProfileResource::make($this->whenLoaded('coachProfile')),
        ];
    }
}
