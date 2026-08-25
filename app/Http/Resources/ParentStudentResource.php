<?php

namespace App\Http\Resources;

use App\Models\ParentStudent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ParentStudent */
class ParentStudentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'user_id' => (string) $this->user_id,
            'student_id' => (string) $this->student_id,
            'relation' => $this->relation,
            'is_primary_contact' => (bool) $this->is_primary_contact,
            'parent' => $this->whenLoaded('user', function (): ?array {
                if ($this->user === null) {
                    return null;
                }

                return [
                    'id' => (string) $this->user->id,
                    'name' => $this->user->name,
                    'email' => $this->user->email,
                    'phone' => $this->user->phone,
                ];
            }),
            'student' => $this->whenLoaded('student', function (): ?array {
                if ($this->student === null) {
                    return null;
                }

                return [
                    'id' => (string) $this->student->id,
                    'name' => $this->student->name,
                    'user_id' => $this->student->user_id === null ? null : (string) $this->student->user_id,
                ];
            }),
        ];
    }
}
