<?php

namespace App\Jobs;

use App\Models\StudentLeaveRequest;
use App\Models\User;
use App\Services\NotificationService;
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
        $notifications = app(NotificationService::class);
        $leave = DB::transaction(function (): ?StudentLeaveRequest {
            $leave = StudentLeaveRequest::query()->whereKey($this->leaveId)->lockForUpdate()->first();
            if ($leave === null || $leave->status !== 'coach_approved' || $leave->auto_approve_at === null || $leave->auto_approve_at->isFuture()) {
                return null;
            }

            $leave->update(['status' => 'approved', 'approval_source' => 'auto', 'admin_reviewed_at' => now()]);

            return $leave->refresh();
        });

        $student = $leave?->load('student.user')->student;
        if ($student?->user instanceof User) {
            $notifications->create(
                $student->user,
                'student_leave_auto_approved',
                ['id' => 'Izin siswa disetujui otomatis', 'en' => 'Student leave automatically approved'],
                ['id' => 'Pengajuan izin Anda disetujui otomatis.', 'en' => 'Your leave request was automatically approved.'],
                ['student_leave_id' => (string) $leave->id, 'status' => $leave->status],
                $leave,
            );
        }
    }
}
