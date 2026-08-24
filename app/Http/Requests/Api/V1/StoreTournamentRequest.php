<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTournamentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'parent_tournament_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('tournaments', 'id')->where(function (Builder $query): void {
                $query->where('tenant_id', $this->user()?->tenant_id);
            })],
            'name' => ['required', 'string', 'max:150'],
            'location' => ['sometimes', 'nullable', 'string', 'max:150'],
            'age_category' => ['sometimes', 'nullable', 'string', 'max:20'],
            'start_date' => ['required', 'date'],
            'end_date' => ['sometimes', 'nullable', 'date', 'after_or_equal:start_date'],
            'description' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'external_source' => ['sometimes', 'nullable', 'string', 'max:50'],
            'status' => ['sometimes', 'string', Rule::in(['upcoming', 'ongoing', 'completed'])],
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->input('parent_tournament_id') !== null && $this->input('parent_tournament_id') === $this->route('id')) {
                $validator->errors()->add('parent_tournament_id', 'Turnamen induk tidak boleh sama dengan turnamen ini');
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'end_date.after_or_equal' => 'Tanggal selesai harus setelah atau sama dengan tanggal mulai',
        ];
    }
}
