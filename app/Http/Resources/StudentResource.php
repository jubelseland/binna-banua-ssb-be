<?php

namespace App\Http\Resources;

use App\Models\Student;
use App\Support\StudentPhotoStorage;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Student
 */
class StudentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'tenant_id' => (string) $this->tenant_id,
            'user_id' => $this->user_id === null ? null : (string) $this->user_id,
            'player_number' => $this->player_number,
            'batch_id' => $this->batch_id === null ? null : (string) $this->batch_id,
            'name' => $this->name,
            'birth_year' => $this->birth_year ?? $this->birthdate?->year,
            'birthdate' => $this->formatDate($this->birthdate),
            'gender' => $this->gender,
            'address' => $this->address,
            'photo_url' => StudentPhotoStorage::url($this->photo_url),
            'photo_path' => $this->photo_path,
            'join_date' => $this->formatDate($this->join_date),
            'status' => $this->status,
            'medical_notes' => $this->when($request->user()?->hasPermission('student.medical.view'), $this->medical_notes),
            'guardians' => $this->when(
                $this->relationLoaded('guardians'),
                fn (): array => StudentGuardianResource::collection($this->guardians)->resolve(),
            ),
        ];
    }

    private function formatDate(mixed $date): ?string
    {
        if ($date === null) {
            return null;
        }

        if ($date instanceof DateTimeInterface) {
            return $date->format('Y-m-d');
        }

        return (string) $date;
    }
}
