<?php

namespace App\Repositories\Eloquent;

use App\Models\Employee;
use App\Models\User;
use App\Repositories\Contracts\EmployeeRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentEmployeeRepository implements EmployeeRepositoryInterface
{
    public function paginateForTenant(User $user, array $filters, int $perPage, string $sort): LengthAwarePaginator
    {
        $query = Employee::query()
            ->where('employees.tenant_id', $user->tenant_id)
            ->with(['user', 'coachProfile']);

        if (isset($filters['status'])) {
            $query->where('employment_status', $filters['status']);
        }

        if (isset($filters['employee_type'])) {
            $query->where('employee_type', $filters['employee_type']);
        }

        [$column, $direction] = $this->parseSort($sort);

        return $query->orderBy($column, $direction)->paginate($perPage)->withQueryString();
    }

    public function findByTenant(User $user, string $id): ?Employee
    {
        return Employee::query()
            ->where('employees.tenant_id', $user->tenant_id)
            ->whereKey($id)
            ->with(['user', 'coachProfile'])
            ->first();
    }

    public function create(array $attributes): Employee
    {
        return Employee::query()->create($attributes)->load(['user', 'coachProfile']);
    }

    public function update(Employee $employee, array $attributes): Employee
    {
        $employee->update($attributes);

        return $employee->refresh()->load(['user', 'coachProfile']);
    }

    public function delete(Employee $employee): void
    {
        $employee->delete();
    }

    /** @return array{0: string, 1: 'asc'|'desc'} */
    private function parseSort(string $sort): array
    {
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        if (! in_array($column, ['id', 'created_at', 'full_name', 'employee_number', 'join_date'], true)) {
            $column = 'created_at';
            $direction = 'desc';
        }

        return [$column, $direction];
    }
}
