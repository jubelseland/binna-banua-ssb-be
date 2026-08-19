<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStudentRequest extends FormRequest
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
                    $query->where('tenant_id', $this->user()?->tenant_id);
                }),
            ],
            'batch_id' => [
                'required',
                'uuid',
                Rule::exists('batches', 'id')->where(function (Builder $query): void {
                    $query->where('tenant_id', $this->user()?->tenant_id);
                }),
            ],
            'name' => ['required', 'string', 'max:150'],
            'birthdate' => ['required', 'date'],
            'gender' => ['required', 'string', 'max:10'],
            'address' => ['sometimes', 'nullable', 'string'],
            'photo_url' => ['sometimes', 'nullable', 'string', 'max:255'],
            'join_date' => ['required', 'date'],
            'status' => ['sometimes', 'string', Rule::in(['active', 'inactive', 'alumni'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'batch_id.required' => 'Batch siswa wajib dipilih',
            'batch_id.exists' => 'Batch siswa tidak ditemukan',
            'name.required' => 'Nama siswa wajib diisi',
            'birthdate.required' => 'Tanggal lahir wajib diisi',
            'gender.required' => 'Jenis kelamin wajib diisi',
            'join_date.required' => 'Tanggal bergabung wajib diisi',
            'status.in' => 'Status siswa tidak valid',
        ];
    }
}
