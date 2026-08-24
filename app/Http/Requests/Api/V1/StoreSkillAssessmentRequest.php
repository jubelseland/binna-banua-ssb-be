<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSkillAssessmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'student_id' => ['required', 'uuid', Rule::exists('students', 'id')->where('tenant_id', $this->user()?->tenant_id)],
            'coach_id' => ['required', 'uuid', Rule::exists('coaches', 'id')->where('tenant_id', $this->user()?->tenant_id)],
            'assessment_date' => ['required', 'date'],
            'category' => ['required', 'string', Rule::in(['teknik', 'fisik', 'taktik', 'mental'])],
            'score' => ['required', 'integer', 'min:1', 'max:100'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'category.in' => 'Kategori skill tidak valid',
            'score.min' => 'Nilai skill minimal 1',
            'score.max' => 'Nilai skill maksimal 100',
        ];
    }
}
