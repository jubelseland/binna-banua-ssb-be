<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmployeeRequest extends FormRequest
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
            'user_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('users', 'id')->where('tenant_id', $this->user()?->tenant_id), Rule::unique('employees', 'user_id')->where('tenant_id', $this->user()?->tenant_id)->ignore($this->route('employee'))],
            'employee_number' => ['sometimes', 'string', 'max:50', Rule::unique('employees', 'employee_number')->where('tenant_id', $this->user()?->tenant_id)->ignore($this->route('employee'))],
            'full_name' => ['sometimes', 'string', 'max:150'],
            'employee_type' => ['sometimes', 'string', 'max:30'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30', 'regex:/^\+?[0-9][0-9\s\-]{7,29}$/', Rule::unique('employees', 'phone')->where('tenant_id', $this->user()?->tenant_id)->ignore($this->route('employee'))],
            'address' => ['sometimes', 'nullable', 'string'],
            'birth_date' => ['sometimes', 'nullable', 'date'],
            'join_date' => ['sometimes', 'date'],
            'employment_status' => ['sometimes', 'string', Rule::in(['active', 'inactive', 'on_leave', 'terminated'])],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['phone.regex' => 'Format nomor telepon tidak valid'];
    }
}
