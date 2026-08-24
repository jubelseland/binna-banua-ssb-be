<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ViolationIndexRequest extends FormRequest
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
                'incident_date', '-incident_date', 'severity', '-severity', 'status', '-status', 'created_at', '-created_at',
            ])],
            'student_id' => ['sometimes', 'uuid', Rule::exists('students', 'id')->where('tenant_id', $this->user()?->tenant_id)],
            'category' => ['sometimes', 'string', 'max:30'],
            'severity' => ['sometimes', 'string', Rule::in(['ringan', 'sedang', 'berat'])],
            'status' => ['sometimes', 'string', Rule::in(['dalam_proses', 'selesai'])],
            'date_from' => ['sometimes', 'date'],
            'date_to' => ['sometimes', 'date', 'after_or_equal:date_from'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'sort.in' => 'Urutan pelanggaran tidak valid',
            'severity.in' => 'Tingkat keparahan tidak valid',
            'status.in' => 'Status penanganan tidak valid',
            'date_to.after_or_equal' => 'Tanggal akhir harus setelah atau sama dengan tanggal awal',
        ];
    }
}
