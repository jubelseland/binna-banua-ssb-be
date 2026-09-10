<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Employee;
use App\Models\EmployeeLeaveRequest;
use App\Models\User;
use App\Support\DocumentStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;

final class EmployeeLeaveService
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    /** @param array<string, mixed> $data */
    public function createForWeb(User $user, array $data): EmployeeLeaveRequest
    {
        $this->ensureAccess($user, 'employee_leave.create');

        return $this->createRecord($user, $data);
    }

    /** @param array<string, mixed> $data */
    public function createForPwa(User $user, array $data): EmployeeLeaveRequest
    {
        if ($user->tenant_id === null || $user->employee === null) {
            throw new ApiException('FORBIDDEN_ROLE', 'Akun ini bukan Employee', 403);
        }

        return $this->createRecord($user, $data);
    }

    /** @param array<string, mixed> $data */
    private function createRecord(User $user, array $data): EmployeeLeaveRequest
    {
        $employee = $this->employeeForRequest($user, $data['employee_id'] ?? null);
        $attachment = $data['attachment'] ?? null;

        if ($attachment !== null && ! $attachment instanceof UploadedFile && ! is_string($attachment)) {
            throw new ApiException('LEAVE_ATTACHMENT_INVALID', 'Lampiran izin tidak valid', 422);
        }

        if (is_string($attachment) && filled($attachment)) {
            DocumentStorage::assertManagedPath($attachment, 'employees/leaves');
        }

        $leave = EmployeeLeaveRequest::query()->create([
            'tenant_id' => $user->tenant_id,
            'employee_id' => $employee->id,
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'reason' => $data['reason'],
            'attachment_path' => $attachment instanceof UploadedFile
                ? DocumentStorage::store($attachment, 'employees/leaves')
                : $attachment,
            'status' => 'submitted',
        ]);

        $this->notifications->createForUsers(
            $this->notifications->admins((string) $user->tenant_id),
            'employee_leave_submitted',
            ['id' => 'Pengajuan izin Official baru', 'en' => 'New employee leave request'],
            ['id' => $employee->full_name . ' mengajukan izin.', 'en' => $employee->full_name . ' submitted a leave request.'],
            ['employee_leave_id' => (string) $leave->id, 'employee_id' => (string) $employee->id, 'status' => $leave->status],
            $leave,
        );

        return $leave;
    }

    /** @return Builder<EmployeeLeaveRequest> */
    public function queryForWeb(User $user): Builder
    {
        if ($user->tenant_id === null) {
            return EmployeeLeaveRequest::query()->whereKey('__no_tenant__');
        }

        $query = EmployeeLeaveRequest::query()->where('tenant_id', $user->tenant_id);

        if (! $user->hasRole('admin')) {
            $employeeId = $user->employee?->getKey();

            if ($employeeId === null) {
                return $query->whereKey('__no_employee__');
            }

            $query->where('employee_id', $employeeId);
        }

        return $query;
    }

    private function employeeForRequest(User $user, mixed $requestedEmployeeId): Employee
    {
        $employeeQuery = Employee::query()->where('tenant_id', $user->tenant_id);

        if (! $user->hasRole('admin')) {
            $employeeQuery->where('user_id', $user->id);
        } elseif ($requestedEmployeeId !== null) {
            $employeeQuery->whereKey($requestedEmployeeId);
        } else {
            $employeeQuery->where('user_id', $user->id);
        }

        $employee = $employeeQuery->first();

        if ($employee === null) {
            throw new ApiException('EMPLOYEE_NOT_FOUND', 'Employee tidak ditemukan', 404);
        }

        return $employee;
    }

    private function ensureAccess(User $user, string $permission): void
    {
        if ($user->tenant_id === null || (! $user->hasRole('admin') && ! $user->hasPermission($permission))) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin mengajukan izin Employee', 403);
        }
    }
}
