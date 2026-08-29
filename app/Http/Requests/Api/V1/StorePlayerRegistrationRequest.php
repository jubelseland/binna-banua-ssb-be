<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StorePlayerRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'player' => ['required', 'array'],
            'player.name' => ['required', 'string', 'max:150'],
            'player.birth_year' => ['required', 'integer', 'min:1900', 'max:' . now()->year],
            'player.gender' => ['sometimes', 'nullable', 'string', 'max:20'],
            'player.address' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'player.medical_notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'guardian' => ['required', 'array'],
            'guardian.name' => ['required', 'string', 'max:150'],
            'guardian.relation' => ['required', 'string', 'in:ayah,ibu,wali'],
            'guardian.phone' => ['required', 'string', 'max:30'],
            'guardian.email' => ['sometimes', 'nullable', 'email', 'max:150'],
            'age_group_id' => ['sometimes', 'nullable', 'uuid'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'consent' => ['accepted'],
        ];
    }
}
