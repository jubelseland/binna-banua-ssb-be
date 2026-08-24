<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTournamentResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'student_id' => ['required', 'uuid', Rule::exists('students', 'id')->where(function (Builder $query): void {
                $query->where('tenant_id', $this->user()?->tenant_id)->whereNull('deleted_at');
            })],
            'match_date' => ['sometimes', 'nullable', 'date'],
            'opponent' => ['sometimes', 'nullable', 'string', 'max:100'],
            'result' => ['sometimes', 'nullable', 'string', Rule::in(['menang', 'kalah', 'seri'])],
            'ranking' => ['sometimes', 'nullable', 'string', 'max:30'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->input('result') === null && $this->input('ranking') === null) {
                $validator->errors()->add('result', 'Hasil menang/kalah/seri atau peringkat wajib diisi');
            }
        }];
    }
}
