<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\AgeCategory;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBatchRequest extends FormRequest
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
            'name' => ['sometimes', 'string', 'max:100'],
            'age_category' => ['sometimes', 'string', Rule::in(array_column(AgeCategory::cases(), 'value'))],
            'coach_id' => [
                'sometimes',
                'nullable',
                'uuid',
                Rule::exists('coaches', 'id')->where(function (Builder $query): void {
                    $query->where('tenant_id', $this->user()?->tenant_id);
                }),
            ],
            'description' => ['sometimes', 'nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.max' => 'Nama kelompok maksimal 100 karakter',
            'age_category.in' => 'Kategori usia tidak valid',
            'coach_id.exists' => 'Pelatih tidak ditemukan',
        ];
    }
}
