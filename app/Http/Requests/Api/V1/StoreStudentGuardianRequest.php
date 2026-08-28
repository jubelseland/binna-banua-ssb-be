<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStudentGuardianRequest extends FormRequest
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
            'student_id' => ['required', 'uuid', Rule::exists('students', 'id')->where('tenant_id', $this->user()?->tenant_id)],
            'name' => ['required', 'string', 'max:150'],
            'relation' => ['required', 'string', 'max:30', Rule::in(['ayah', 'ibu', 'wali', 'lainnya'])],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9][0-9\s\-]{7,29}$/', Rule::unique('student_guardians', 'phone')->where(fn (Builder $query): Builder => $query->where('tenant_id', $this->user()?->tenant_id)->where('student_id', $this->input('student_id')))],
            'email' => ['nullable', 'email', 'max:150'],
            'is_primary_contact' => ['sometimes', 'boolean'],
            'is_emergency_contact' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
