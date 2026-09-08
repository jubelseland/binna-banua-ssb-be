<?php

namespace App\Services;

use App\Models\Employee;
use Illuminate\Support\Str;

final class EmployeeNumberService
{
    public function nextNumber(string $tenantId, string $roleCode = 'employee'): string
    {
        $prefix = Str::upper($roleCode);
        $highestNumber = Employee::query()
            ->where('tenant_id', $tenantId)
            ->where('employee_number', 'like', $prefix . '-%')
            ->pluck('employee_number')
            ->map(function (mixed $number): int {
                if (! is_string($number) || preg_match('/-(\d+)$/', $number, $matches) !== 1) {
                    return 0;
                }

                return (int) $matches[1];
            })
            ->max();

        return $prefix . '-' . str_pad((string) ($highestNumber + 1), 3, '0', STR_PAD_LEFT);
    }
}
