<?php

namespace App\Actions\Leave;

use App\Exceptions\ApiException;
use App\Models\EmployeeLeaveRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ReviewEmployeeLeave
{
    public function __invoke(EmployeeLeaveRequest $leave, User $admin, bool $approve): EmployeeLeaveRequest
    {
        if ($admin->tenant_id === null || (string) $leave->tenant_id !== (string) $admin->tenant_id) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Izin Employee tidak ditemukan', 404);
        }

        if (! $admin->hasRole('admin') && ! $admin->hasPermission($approve ? 'employee_leave.approve' : 'employee_leave.reject')) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin mereview izin Employee', 403);
        }

        return DB::transaction(function () use ($leave, $admin, $approve): EmployeeLeaveRequest {
            $record = EmployeeLeaveRequest::query()
                ->where('tenant_id', $admin->tenant_id)
                ->whereKey($leave->getKey())
                ->lockForUpdate()
                ->first();

            if ($record === null) {
                throw new ApiException('RESOURCE_NOT_FOUND', 'Izin Employee tidak ditemukan', 404);
            }

            if ($record->status !== 'submitted') {
                throw new ApiException('LEAVE_ALREADY_REVIEWED', 'Izin sudah direview', 409);
            }

            $record->update([
                'status' => $approve ? 'approved' : 'rejected',
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);

            return $record->refresh();
        });
    }
}
