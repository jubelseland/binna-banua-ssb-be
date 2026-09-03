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
            'nik' => $this->nik,
            'nisn' => $this->nisn,
            'name' => $this->name,
            'birth_date' => $this->formatDate($this->birth_date),
            'gender' => $this->gender,
            'address' => $this->address,
            'photo_path' => StudentPhotoStorage::url($this->photo_path),
            'join_date' => $this->formatDate($this->join_date),
            'registration_status' => $this->registration_status,
            'player_status' => $this->player_status,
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
