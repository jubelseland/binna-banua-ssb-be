<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkAttendanceRequest extends FormRequest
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
            'attendances' => ['required', 'array', 'min:1', 'max:100'],
            'attendances.*.student_id' => [
                'required',
                'uuid',
                'distinct',
                Rule::exists('students', 'id')->where(function (Builder $query): void {
                    $query
                        ->where('tenant_id', $this->user()?->tenant_id)
                        ->whereNull('deleted_at');
                }),
            ],
            'attendances.*.status' => ['required', 'string', Rule::in(['hadir', 'izin', 'sakit', 'alpa'])],
            'attendances.*.note' => ['sometimes', 'nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'attendances.required' => 'Data absensi wajib diisi',
            'attendances.min' => 'Minimal satu absensi harus dikirim',
            'attendances.*.student_id.exists' => 'Siswa absensi tidak ditemukan',
            'attendances.*.student_id.distinct' => 'Siswa tidak boleh dicatat dua kali',
            'attendances.*.status.in' => 'Status absensi tidak valid',
        ];
    }
}
