<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDomainStudentRequest extends FormRequest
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
            'user_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('users', 'id')->where('tenant_id', $this->user()?->tenant_id), Rule::unique('students', 'user_id')->where('tenant_id', $this->user()?->tenant_id)->whereNull('deleted_at')->ignore($this->route('student'))],
            'player_number' => ['sometimes', 'nullable', 'string', 'max:50', Rule::unique('students', 'player_number')->where('tenant_id', $this->user()?->tenant_id)->ignore($this->route('student'))],
            'name' => ['sometimes', 'string', 'max:150'],
            'birth_year' => ['sometimes', 'integer', 'min:1900', 'max:' . now()->year],
            'gender' => ['sometimes', 'nullable', 'string', 'max:20'],
            'address' => ['sometimes', 'nullable', 'string'],
            'join_date' => ['sometimes', 'date'],
            'status' => ['sometimes', 'string', Rule::in(['active', 'inactive', 'alumni'])],
            'medical_notes' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
