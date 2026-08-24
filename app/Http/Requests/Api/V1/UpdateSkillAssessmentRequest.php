<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSkillAssessmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'assessment_date' => ['sometimes', 'date'],
            'category' => ['sometimes', 'string', Rule::in(['teknik', 'fisik', 'taktik', 'mental'])],
            'score' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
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
