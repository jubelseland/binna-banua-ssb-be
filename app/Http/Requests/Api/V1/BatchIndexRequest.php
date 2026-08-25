<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\AgeCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BatchIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'sort' => ['sometimes', 'string', Rule::in([
                'created_at',
                '-created_at',
                'name',
                '-name',
                'age_category',
                '-age_category',
            ])],
            'age_category' => ['sometimes', 'string', Rule::in(array_column(AgeCategory::cases(), 'value'))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'per_page.max' => 'Jumlah data maksimal 100',
            'sort.in' => 'Urutan batch tidak valid',
            'age_category.in' => 'Kategori usia tidak valid',
        ];
    }
}
