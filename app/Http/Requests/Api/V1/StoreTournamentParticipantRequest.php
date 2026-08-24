<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTournamentParticipantRequest extends FormRequest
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
            'team_name' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }
}
