<?php

namespace App\Http\Resources;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\Violation;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Violation */
class ViolationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $isParent = $user instanceof User && $user->role === UserRole::OrangTua;
        $childrenIds = $isParent && $user->relationLoaded('children')
            ? $user->children->modelKeys()
            : [];
        $studentIsVisible = ! $isParent || in_array($this->student_id, $childrenIds, true);
        $victimIsVisible = ! $isParent || in_array($this->victim_student_id, $childrenIds, true);

        return [
            'id' => (string) $this->id,
            'student_id' => $this->when($studentIsVisible && $this->student_id !== null, (string) $this->student_id),
            'student' => $this->when($studentIsVisible, $this->whenLoaded('student', function (): ?array {
                if ($this->student === null) {
                    return null;
                }

                return ['id' => (string) $this->student->id, 'name' => $this->student->name];
            })),
            'victim_student_id' => $this->when($victimIsVisible && $this->victim_student_id !== null, (string) $this->victim_student_id),
            'victim_student' => $this->when($victimIsVisible, $this->whenLoaded('victimStudent', function (): ?array {
                if ($this->victimStudent === null) {
                    return null;
                }

                return ['id' => (string) $this->victimStudent->id, 'name' => $this->victimStudent->name];
            })),
            'category' => $this->category,
            'severity' => $this->severity,
            'incident_date' => $this->formatDate($this->incident_date),
            'description' => $this->description,
            'action_taken' => $this->action_taken,
            'status' => $this->status,
            'reported_by' => $this->when(! $isParent, $this->whenLoaded('reporter', function (): ?array {
                if ($this->reporter === null) {
                    return null;
                }

                return ['id' => (string) $this->reporter->id, 'name' => $this->reporter->name];
            })),
            'visibility' => 'private',
        ];
    }

    private function formatDate(mixed $date): ?string
    {
        return $date instanceof DateTimeInterface ? $date->format('Y-m-d') : ($date === null ? null : (string) $date);
    }
}
