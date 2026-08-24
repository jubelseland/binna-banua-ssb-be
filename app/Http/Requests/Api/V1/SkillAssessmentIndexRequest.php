<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SkillAssessmentIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'sort' => ['sometimes', 'string', Rule::in([
                'assessment_date', '-assessment_date', 'score', '-score', 'created_at', '-created_at',
            ])],
            'student_id' => ['sometimes', 'uuid', Rule::exists('students', 'id')->where('tenant_id', $this->user()?->tenant_id)],
            'coach_id' => ['sometimes', 'uuid', Rule::exists('coaches', 'id')->where('tenant_id', $this->user()?->tenant_id)],
            'category' => ['sometimes', 'string', Rule::in(['teknik', 'fisik', 'taktik', 'mental'])],
            'date_from' => ['sometimes', 'date'],
            'date_to' => ['sometimes', 'date', 'after_or_equal:date_from'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'sort.in' => 'Urutan penilaian skill tidak valid',
            'category.in' => 'Kategori skill tidak valid',
            'date_to.after_or_equal' => 'Tanggal akhir harus setelah atau sama dengan tanggal awal',
        ];
    }
}
