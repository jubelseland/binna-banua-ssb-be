<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttendanceExportRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'format' => ['sometimes', 'string', Rule::in(['csv'])],
            'schedule_id' => ['sometimes', 'uuid'],
            'student_id' => ['sometimes', 'uuid'],
            'status' => ['sometimes', 'string', Rule::in(['hadir', 'izin', 'sakit', 'alpa'])],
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
            'format.in' => 'Format export yang tersedia saat ini adalah CSV',
            'status.in' => 'Status absensi tidak valid',
            'date_to.after_or_equal' => 'Batas akhir tanggal tidak valid',
        ];
    }
}
