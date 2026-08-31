<?php

namespace App\Jobs;

use App\Models\StudentLeaveRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class AutoApproveStudentLeave implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public string $leaveId) {}

    public function handle(): void
    {
        DB::transaction(function (): void {
            $leave = StudentLeaveRequest::query()->whereKey($this->leaveId)->lockForUpdate()->first();
            if ($leave === null || $leave->status !== 'coach_approved' || $leave->auto_approve_at === null || $leave->auto_approve_at->isFuture()) {
                return;
            }

            $leave->update(['status' => 'approved', 'approval_source' => 'auto', 'admin_reviewed_at' => now()]);
        });
    }
}
