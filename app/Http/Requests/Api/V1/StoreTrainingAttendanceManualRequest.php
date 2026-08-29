<?php

namespace App\Http\Requests\Api\V1;

use App\Models\StudentAttendanceEntry;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTrainingAttendanceManualRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'student_id' => ['required', 'uuid'],
            'status' => ['required', 'string', Rule::in(StudentAttendanceEntry::statuses())],
            'notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'student_id.required' => 'Siswa wajib dipilih.',
            'status.required' => 'Status absensi wajib diisi.',
            'status.in' => 'Status absensi tidak valid.',
        ];
    }
}
