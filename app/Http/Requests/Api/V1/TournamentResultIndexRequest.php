<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TournamentResultIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'sort' => ['sometimes', 'string', Rule::in([
                'match_date', '-match_date', 'result', '-result', 'ranking', '-ranking', 'created_at', '-created_at',
            ])],
            'student_id' => ['sometimes', 'uuid', Rule::exists('students', 'id')->where('tenant_id', $this->user()?->tenant_id)],
            'result' => ['sometimes', 'string', Rule::in(['menang', 'kalah', 'seri'])],
            'date_from' => ['sometimes', 'date'],
            'date_to' => ['sometimes', 'date', 'after_or_equal:date_from'],
        ];
    }
}
