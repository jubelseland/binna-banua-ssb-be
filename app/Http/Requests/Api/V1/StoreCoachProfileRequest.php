<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCoachProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')->where('tenant_id', $this->user()?->tenant_id), Rule::unique('coach_profiles', 'employee_id')->where('tenant_id', $this->user()?->tenant_id)],
            'specialization' => ['nullable', 'string', 'max:100'],
            'license_number' => ['nullable', 'string', 'max:100', Rule::unique('coach_profiles', 'license_number')->where('tenant_id', $this->user()?->tenant_id)],
            'coaching_notes' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
