<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeIndexRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'sort' => ['sometimes', 'string', Rule::in(['id', '-id', 'created_at', '-created_at', 'full_name', '-full_name', 'employee_number', '-employee_number', 'join_date', '-join_date'])],
            'status' => ['sometimes', 'string', Rule::in(['active', 'inactive', 'on_leave', 'terminated'])],
            'employee_type' => ['sometimes', 'string', 'max:30'],
        ];
    }
}
