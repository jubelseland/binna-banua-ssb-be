<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCoachProfileRequest extends FormRequest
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
            'full_name' => ['sometimes', 'string', 'max:150'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'address' => ['sometimes', 'nullable', 'string'],
            'gender' => ['sometimes', 'nullable', Rule::in(['male', 'female'])],
            'religion' => ['sometimes', 'nullable', Rule::in(['islam', 'kristen', 'katolik', 'hindu', 'buddha', 'konghucu', 'lainnya'])],
            'license_number' => ['sometimes', 'nullable', 'string', 'max:100', Rule::unique('coach_profiles', 'license_number')->where('tenant_id', $this->user()?->tenant_id)->ignore($this->route('coachProfile'))],
        ];
    }
}
