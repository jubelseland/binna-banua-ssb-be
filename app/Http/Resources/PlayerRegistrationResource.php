<?php

namespace App\Http\Resources;

use App\Models\PlayerRegistration;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PlayerRegistration */
class PlayerRegistrationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'registration_number' => $this->registration_number,
            'status' => $this->status,
            'player' => [
                'name' => $this->player_name,
                'birth_year' => $this->birth_year,
                'gender' => $this->gender,
                'address' => $this->address,
                'medical_notes' => $this->when($request->user()?->hasPermission('staff.registration.view'), $this->medical_notes),
            ],
            'guardian' => [
                'name' => $this->guardian_name,
                'relation' => $this->guardian_relation,
                'phone' => $this->guardian_phone,
                'email' => $this->guardian_email,
            ],
            'age_group' => $this->when($this->relationLoaded('ageGroup') && $this->ageGroup !== null, fn (): array => [
                'id' => (string) $this->ageGroup->id,
                'code' => $this->ageGroup->code,
                'name' => $this->ageGroup->name,
            ]),
            'notes' => $this->notes,
            'consented_at' => $this->consented_at?->toISOString(),
            'submitted_at' => $this->submitted_at?->toISOString(),
            'reviewed_at' => $this->reviewed_at?->toISOString(),
            'student_id' => $this->student_id === null ? null : (string) $this->student_id,
            'documents' => $this->when($this->relationLoaded('documents'), fn (): array => RegistrationDocumentResource::collection($this->documents)->resolve()),
            'status_history' => $this->when($this->relationLoaded('statusHistories'), fn (): array => $this->statusHistories->map(fn ($history): array => [
                'id' => (string) $history->id,
                'from_status' => $history->from_status,
                'to_status' => $history->to_status,
                'note' => $history->note,
                'changed_by' => $history->changed_by === null ? null : (string) $history->changed_by,
                'created_at' => $history->created_at?->toISOString(),
            ])->values()->all()),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
