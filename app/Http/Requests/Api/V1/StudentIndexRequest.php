<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentIndexRequest extends FormRequest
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
                'birthdate',
                '-birthdate',
                'join_date',
                '-join_date',
                'status',
                '-status',
            ])],
            'status' => ['sometimes', 'string', Rule::in(['active', 'inactive', 'alumni'])],
            'batch_id' => [
                'sometimes',
                'uuid',
                Rule::exists('batches', 'id')->where(function (Builder $query): void {
                    $query->where('tenant_id', $this->user()?->tenant_id);
                }),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'per_page.max' => 'Jumlah data maksimal 100',
            'sort.in' => 'Urutan data tidak valid',
            'status.in' => 'Status siswa tidak valid',
            'batch_id.exists' => 'Batch siswa tidak ditemukan',
        ];
    }
}
