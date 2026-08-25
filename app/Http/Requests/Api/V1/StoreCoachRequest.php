<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\UserRole;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCoachRequest extends FormRequest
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
                'required',
                'uuid',
                Rule::exists('users', 'id')->where(function (Builder $query): void {
                    $query
                        ->where('tenant_id', $this->user()?->tenant_id)
                        ->where('role', UserRole::Pelatih->value);
                }),
                Rule::unique('coaches', 'user_id')->where(function (Builder $query): void {
                    $query->where('tenant_id', $this->user()?->tenant_id);
                }),
            ],
            'name' => ['required', 'string', 'max:150'],
            'specialization' => ['sometimes', 'nullable', 'string', 'max:100'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'join_date' => ['sometimes', 'nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'user_id.required' => 'Akun pelatih wajib dipilih',
            'user_id.exists' => 'Akun pelatih tidak ditemukan atau bukan role pelatih',
            'user_id.unique' => 'Akun tersebut sudah terdaftar sebagai pelatih',
            'name.required' => 'Nama pelatih wajib diisi',
        ];
    }
}
