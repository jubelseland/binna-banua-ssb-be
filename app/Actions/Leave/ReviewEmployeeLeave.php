<?php

namespace App\Actions\Leave;

use App\Exceptions\ApiException;
use App\Models\EmployeeLeaveRequest;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;

final class ReviewEmployeeLeave
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    public function __invoke(EmployeeLeaveRequest $leave, User $admin, bool $approve, ?string $reviewNotes = null): EmployeeLeaveRequest
    {
        if ($admin->tenant_id === null || (string) $leave->tenant_id !== (string) $admin->tenant_id) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Izin Employee tidak ditemukan', 404);
        }

        if (! $admin->hasRole('admin') && ! $admin->hasPermission($approve ? 'employee_leave.approve' : 'employee_leave.reject')) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin mereview izin Employee', 403);
        }

        $record = DB::transaction(function () use ($leave, $admin, $approve, $reviewNotes): EmployeeLeaveRequest {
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
                'review_notes' => $reviewNotes,
            ]);

            return $record->refresh();
        });

        $employeeUser = $record->load('employee.user')->employee?->user;
        if ($employeeUser instanceof User) {
            $this->notifications->create(
                $employeeUser,
                'employee_leave_reviewed',
                ['id' => 'Status izin Official', 'en' => 'Employee leave status'],
                ['id' => 'Pengajuan izin Anda ' . ($approve ? 'disetujui' : 'ditolak') . '.', 'en' => 'Your leave request was ' . ($approve ? 'approved' : 'rejected') . '.'],
                ['employee_leave_id' => (string) $record->id, 'status' => $record->status],
                $record,
            );
        }

        return $record;
    }
}
