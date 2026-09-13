<?php

namespace App\Actions\Leave;

use App\Exceptions\ApiException;
use App\Models\StudentLeaveRequest;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;

final class ReviewStudentLeaveByAdmin
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    public function __invoke(StudentLeaveRequest $leave, User $admin, bool $approve, ?string $reviewNotes = null): StudentLeaveRequest
    {
        $record = DB::transaction(function () use ($leave, $admin, $approve, $reviewNotes): StudentLeaveRequest {
            $record = StudentLeaveRequest::query()
                ->where('tenant_id', $admin->tenant_id)
                ->whereKey($leave->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($record->status, ['submitted', 'coach_approved'], true)) {
                throw new ApiException('LEAVE_NOT_READY', 'Izin tidak dapat direview Admin pada status saat ini', 422);
            }

            $record->update([
                'status' => $approve ? 'approved' : 'rejected',
                'admin_reviewed_by' => $admin->id,
                'admin_reviewed_at' => now(),
                'admin_review_notes' => $reviewNotes,
                'approval_source' => $approve ? 'admin' : null,
            ]);

            return $record->refresh();
        });

        $student = $record->load('student.user')->student;
        if ($student?->user instanceof User) {
            $this->notifications->create(
                $student->user,
                'student_leave_admin_reviewed',
                ['id' => 'Keputusan izin siswa', 'en' => 'Student leave decision'],
                ['id' => 'Pengajuan izin Anda ' . ($approve ? 'disetujui' : 'ditolak') . ' Admin.', 'en' => 'Your leave request was ' . ($approve ? 'approved' : 'rejected') . ' by the administrator.'],
                ['student_leave_id' => (string) $record->id, 'status' => $record->status],
                $record,
            );
        }

        return $record;
    }
}
