<?php

namespace App\Services;

use App\Models\Employee;

final class EmployeeNumberService
{
    public function nextNumber(string $tenantId, ?string $employeeName = null): string
    {
        return app(NameCodeGenerator::class)->generate(
            Employee::class,
            $employeeName ?? 'employee',
            $tenantId,
            'employee_number',
            50,
        );
    }
}
