<?php

namespace App\Actions\Leave;

use App\Exceptions\ApiException;
use App\Models\StudentLeaveRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ReviewStudentLeaveByAdmin
{
    public function __invoke(StudentLeaveRequest $leave, User $admin, bool $approve): StudentLeaveRequest
    {
        return DB::transaction(function () use ($leave, $admin, $approve): StudentLeaveRequest {
            $record = StudentLeaveRequest::query()
                ->where('tenant_id', $admin->tenant_id)
                ->whereKey($leave->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($record->status !== 'coach_approved') {
                throw new ApiException('LEAVE_NOT_READY', 'Izin belum siap direview Admin', 422);
            }

            $record->update([
                'status' => $approve ? 'approved' : 'rejected',
                'admin_reviewed_by' => $admin->id,
                'admin_reviewed_at' => now(),
                'approval_source' => $approve ? 'admin' : null,
            ]);

            return $record->refresh();
        });
    }
}
