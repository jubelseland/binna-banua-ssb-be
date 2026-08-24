<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttendanceIndexRequest extends FormRequest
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
                'recorded_at',
                '-recorded_at',
                'status',
                '-status',
                'created_at',
                '-created_at',
            ])],
            'status' => ['sometimes', 'string', Rule::in(['hadir', 'izin', 'sakit', 'alpa'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sort.in' => 'Urutan absensi tidak valid',
            'status.in' => 'Status absensi tidak valid',
        ];
    }
}
