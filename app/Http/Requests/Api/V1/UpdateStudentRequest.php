<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\UserRole;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudentRequest extends FormRequest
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
            'user_id' => [
                'sometimes',
                'nullable',
                'uuid',
                Rule::exists('users', 'id')->where(function (Builder $query): void {
                    $query
                        ->where('tenant_id', $this->user()?->tenant_id)
                        ->where('role', UserRole::Siswa->value);
                }),
                Rule::unique('students', 'user_id')
                    ->where(function (Builder $query): void {
                        $query
                            ->where('tenant_id', $this->user()?->tenant_id)
                            ->whereNull('deleted_at');
                    })
                    ->ignore($this->route('id'), 'id'),
            ],
            'batch_id' => [
                'sometimes',
                'uuid',
                Rule::exists('batches', 'id')->where(function (Builder $query): void {
                    $query->where('tenant_id', $this->user()?->tenant_id);
                }),
            ],
            'name' => ['sometimes', 'string', 'max:150'],
            'birthdate' => ['sometimes', 'date'],
            'gender' => ['sometimes', 'string', 'max:10'],
            'address' => ['sometimes', 'nullable', 'string'],
            'photo' => ['sometimes', 'nullable', 'image', 'max:5120'],
            'join_date' => ['sometimes', 'date'],
            'status' => ['sometimes', 'string', Rule::in(['active', 'inactive', 'alumni'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'batch_id.exists' => 'Batch siswa tidak ditemukan',
            'user_id.exists' => 'Akun siswa tidak ditemukan atau bukan role siswa',
            'status.in' => 'Status siswa tidak valid',
        ];
    }
}
