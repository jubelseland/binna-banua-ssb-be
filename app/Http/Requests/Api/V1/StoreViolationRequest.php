<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreViolationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $studentRule = Rule::exists('students', 'id')->where(function (Builder $query): void {
            $query->where('tenant_id', $this->user()?->tenant_id)->whereNull('deleted_at');
        });

        return [
            'student_id' => ['sometimes', 'nullable', 'uuid', $studentRule],
            'victim_student_id' => ['sometimes', 'nullable', 'uuid', $studentRule],
            'category' => ['required', 'string', 'max:30'],
            'severity' => ['required', 'string', Rule::in(['ringan', 'sedang', 'berat'])],
            'incident_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:10000'],
            'action_taken' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $studentId = $this->input('student_id');
            $victimStudentId = $this->input('victim_student_id');
            $category = mb_strtolower(trim((string) $this->input('category')));

            if ($studentId === null && $victimStudentId === null) {
                $validator->errors()->add('student_id', 'Siswa pelaku atau korban wajib diisi');
            }

            if ($studentId !== null && $studentId === $victimStudentId) {
                $validator->errors()->add('victim_student_id', 'Siswa pelaku dan korban harus berbeda');
            }

            if ($category === 'bullying' && ($studentId === null || $victimStudentId === null)) {
                $validator->errors()->add('victim_student_id', 'Kasus bullying wajib mencatat pelaku dan korban');
            }

            if ($category !== 'bullying' && $victimStudentId !== null) {
                $validator->errors()->add('victim_student_id', 'Korban hanya dapat diisi untuk kategori bullying');
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'category.required' => 'Kategori pelanggaran wajib diisi',
            'severity.in' => 'Tingkat keparahan tidak valid',
            'incident_date.required' => 'Tanggal kejadian wajib diisi',
            'description.required' => 'Deskripsi kejadian wajib diisi',
        ];
    }
}
