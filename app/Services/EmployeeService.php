<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Employee;
use App\Models\User;
use App\Repositories\Contracts\EmployeeRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EmployeeService
{
    public function __construct(private EmployeeRepositoryInterface $employees) {}

    /** @param array<string, mixed> $filters */
    public function paginate(User $user, array $filters): LengthAwarePaginator
    {
        $this->ensureAccess($user, false);

        return $this->employees->paginateForTenant(
            $user,
            $filters,
            (int) ($filters['per_page'] ?? 15),
            (string) ($filters['sort'] ?? '-created_at'),
        );
    }

    public function find(User $user, string $id): Employee
    {
        $this->ensureAccess($user, false);
        $employee = $this->employees->findByTenant($user, $id);

        if ($employee === null) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Personel tidak ditemukan', 404);
        }

        return $employee;
    }

    /** @param array<string, mixed> $attributes */
    public function create(User $user, array $attributes): Employee
    {
        $this->ensureAccess($user);
        $attributes['tenant_id'] = $user->tenant_id;
        $attributes['name'] = $attributes['name'] ?? $attributes['full_name'];
        $attributes['full_name'] = $attributes['full_name'] ?? $attributes['name'];
        $attributes['email'] ??= sprintf('employee-%s@ssb.local', $attributes['employee_number']);
        if (isset($attributes['birth_date'])) {
            $attributes['date_of_birth'] = $attributes['birth_date'];
            unset($attributes['birth_date']);
        }
        $attributes['hire_date'] = $attributes['hire_date'] ?? $attributes['join_date'] ?? now()->toDateString();
        $attributes['join_date'] = $attributes['join_date'] ?? $attributes['hire_date'];
        $attributes['employment_type'] ??= 'full_time';
        $attributes['job_title'] ??= $attributes['employee_type'] ?? 'Staff SSB';
        $attributes['employment_status'] ??= 'active';
        $attributes['is_active'] ??= $attributes['employment_status'] === 'active';

        return $this->employees->create($attributes);
    }

    /** @param array<string, mixed> $attributes */
    public function update(User $user, string $id, array $attributes): Employee
    {
        $this->ensureAccess($user);
        $employee = $this->find($user, $id);

        if (isset($attributes['full_name'])) {
            $attributes['name'] = $attributes['full_name'];
        }

        if (isset($attributes['birth_date'])) {
            $attributes['date_of_birth'] = $attributes['birth_date'];
            unset($attributes['birth_date']);
        }

        if (isset($attributes['employment_status'])) {
            $attributes['is_active'] = $attributes['employment_status'] === 'active';
        }

        return $this->employees->update($employee, $attributes);
    }

    public function delete(User $user, string $id): void
    {
        $this->ensureAccess($user);
        $this->employees->delete($this->find($user, $id));
    }

    private function ensureAccess(User $user, bool $write = true): void
    {
        if ($user->tenant_id === null) {
            throw new ApiException('FORBIDDEN_ROLE', 'Akun belum terhubung ke SSB', 403);
        }

        $allowed = $user->hasRole('admin')
            || $user->hasPermission($write ? 'staff.employee.manage' : 'staff.employee.view');

        if (! $allowed) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin mengakses data personel', 403);
        }
    }
}
