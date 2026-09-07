<?php

namespace App\Services;

use App\Models\Employee;

final class EmployeeNumberService
{
    public function nextNumber(string $tenantId): string
    {
        $highestNumber = Employee::query()
            ->where('tenant_id', $tenantId)
            ->where('employee_number', 'like', 'EMP-%')
            ->pluck('employee_number')
            ->map(function (mixed $number): int {
                if (! is_string($number) || preg_match('/^EMP-(\d+)$/', $number, $matches) !== 1) {
                    return 0;
                }

                return (int) $matches[1];
            })
            ->max();

        return 'EMP-' . str_pad((string) ($highestNumber + 1), 3, '0', STR_PAD_LEFT);
    }
}
