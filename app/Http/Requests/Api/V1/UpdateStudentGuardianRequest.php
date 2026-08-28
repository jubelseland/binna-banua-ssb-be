<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudentGuardianRequest extends FormRequest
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
            'name' => ['sometimes', 'string', 'max:150'],
            'relation' => ['sometimes', 'string', 'max:30', Rule::in(['ayah', 'ibu', 'wali', 'lainnya'])],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30', 'regex:/^\+?[0-9][0-9\s\-]{7,29}$/', Rule::unique('student_guardians', 'phone')->where(fn (Builder $query): Builder => $query->where('tenant_id', $this->user()?->tenant_id))->ignore($this->route('guardian'), 'id')],
            'email' => ['sometimes', 'nullable', 'email', 'max:150'],
            'is_primary_contact' => ['sometimes', 'boolean'],
            'is_emergency_contact' => ['sometimes', 'boolean'],
            'notes' => ['sometimes', 'nullable', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Format nomor telepon tidak valid',
            'phone.unique' => 'Nomor telepon wali sudah terdaftar',
        ];
    }
}
