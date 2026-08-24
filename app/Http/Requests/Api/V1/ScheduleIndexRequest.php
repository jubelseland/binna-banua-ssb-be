<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ScheduleIndexRequest extends FormRequest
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
                'session_date',
                '-session_date',
                'start_time',
                '-start_time',
                'created_at',
                '-created_at',
            ])],
            'batch_id' => [
                'sometimes',
                'uuid',
                Rule::exists('batches', 'id')->where(function (Builder $query): void {
                    $query->where('tenant_id', $this->user()?->tenant_id);
                }),
            ],
            'session_date' => ['sometimes', 'date'],
            'date_from' => ['sometimes', 'date'],
            'date_to' => ['sometimes', 'date', 'after_or_equal:date_from'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sort.in' => 'Urutan jadwal tidak valid',
            'batch_id.exists' => 'Kelompok jadwal tidak ditemukan',
            'date_to.after_or_equal' => 'Batas akhir tanggal tidak valid',
        ];
    }
}
