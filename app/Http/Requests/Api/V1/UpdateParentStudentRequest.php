<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\UserRole;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateParentStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'user_id' => [
                'sometimes',
                'uuid',
                Rule::exists('users', 'id')->where(function (Builder $query): void {
                    $query
                        ->where('tenant_id', $this->user()?->tenant_id)
                        ->where('role', UserRole::OrangTua->value);
                }),
                Rule::unique('parent_student', 'user_id')
                    ->where(function (Builder $query): void {
                        $query->where('student_id', $this->input('student_id'));
                    })
                    ->ignore($this->route('id'), 'id'),
            ],
            'student_id' => [
                'sometimes',
                'uuid',
                Rule::exists('students', 'id')->where(function (Builder $query): void {
                    $query
                        ->where('tenant_id', $this->user()?->tenant_id)
                        ->whereNull('deleted_at');
                }),
            ],
            'relation' => ['sometimes', 'string', Rule::in(['ayah', 'ibu', 'wali'])],
            'is_primary_contact' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'user_id.exists' => 'Akun orang tua tidak ditemukan atau bukan role orang tua',
            'student_id.exists' => 'Siswa tidak ditemukan',
            'relation.in' => 'Relasi harus ayah, ibu, atau wali',
        ];
    }
}
