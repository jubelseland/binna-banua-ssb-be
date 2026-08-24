<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateScheduleRequest extends FormRequest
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
            'batch_id' => [
                'sometimes',
                'uuid',
                Rule::exists('batches', 'id')->where(function (Builder $query): void {
                    $query->where('tenant_id', $this->user()?->tenant_id);
                }),
            ],
            'coach_id' => [
                'sometimes',
                'nullable',
                'uuid',
                Rule::exists('coaches', 'id')->where(function (Builder $query): void {
                    $query->where('tenant_id', $this->user()?->tenant_id);
                }),
            ],
            'session_date' => ['sometimes', 'date'],
            'start_time' => ['sometimes', 'date_format:H:i'],
            'end_time' => ['sometimes', 'date_format:H:i'],
            'location' => ['sometimes', 'nullable', 'string', 'max:150'],
            'notes' => ['sometimes', 'nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'batch_id.exists' => 'Kelompok latihan tidak ditemukan',
            'coach_id.exists' => 'Pelatih jadwal tidak ditemukan',
            'start_time.date_format' => 'Format waktu mulai harus HH:MM',
            'end_time.date_format' => 'Format waktu selesai harus HH:MM',
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->filled('start_time') && $this->filled('end_time') && $this->input('end_time') <= $this->input('start_time')) {
                $validator->errors()->add('end_time', 'Waktu selesai harus setelah waktu mulai');
            }
        }];
    }
}
