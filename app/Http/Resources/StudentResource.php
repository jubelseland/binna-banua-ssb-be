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
            'batch_id' => (string) $this->batch_id,
            'name' => $this->name,
            'birthdate' => $this->formatDate($this->birthdate),
            'gender' => $this->gender,
            'address' => $this->address,
            'photo_url' => StudentPhotoStorage::url($this->photo_url),
            'join_date' => $this->formatDate($this->join_date),
            'status' => $this->status,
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
