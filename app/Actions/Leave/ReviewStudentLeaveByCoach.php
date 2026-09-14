<?php

namespace App\Actions\Leave;

use App\Exceptions\ApiException;
use App\Models\StudentLeaveRequest;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;

final class ReviewStudentLeaveByCoach
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    public function __invoke(StudentLeaveRequest $leave, User $coach, bool $approve): StudentLeaveRequest
    {
        $coachProfileId = $coach->coachProfile?->getKey();

        if ($coachProfileId === null || ! $leave->student?->squadMemberships()
            ->where('status', 'active')
            ->whereHas('squad.coachAssignments', fn ($query) => $query
                ->active()
                ->where('coach_profile_id', $coachProfileId))
            ->exists()) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Izin siswa tidak ditemukan', 404);
        }

        $record = DB::transaction(function () use ($leave, $coach, $approve): StudentLeaveRequest {
            $record = StudentLeaveRequest::query()
                ->where('tenant_id', $coach->tenant_id)
                ->whereKey($leave->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($record->status !== 'submitted') {
                throw new ApiException('LEAVE_ALREADY_REVIEWED', 'Izin sudah direview', 409);
            }

            $record->update([
                'status' => $approve ? 'coach_approved' : 'rejected',
                'coach_reviewed_by' => $coach->id,
                'coach_reviewed_at' => now(),
                'auto_approve_at' => null,
            ]);

            return $record->refresh();
        });

        $student = $record->load('student.user')->student;
        if ($student?->user instanceof User) {
            $status = $approve ? 'disetujui Coach' : 'ditolak Coach';
            $this->notifications->create(
                $student->user,
                'student_leave_coach_reviewed',
                ['id' => 'Status izin siswa diperbarui', 'en' => 'Student leave status updated'],
                ['id' => 'Pengajuan izin Anda ' . $status . '.', 'en' => 'Your leave request was ' . ($approve ? 'approved' : 'rejected') . ' by the coach.'],
                ['student_leave_id' => (string) $record->id, 'status' => $record->status],
                $record,
            );
        }

        $this->notifications->createForUsers(
            $this->notifications->studentLeaveAdminReviewers((string) $record->tenant_id),
            'student_leave_coach_reviewed',
            $approve
                ? ['id' => 'Izin siswa menunggu keputusan Admin', 'en' => 'Student leave awaiting administrator decision']
                : ['id' => 'Izin siswa ditolak Coach', 'en' => 'Student leave rejected by coach'],
            ['id' => 'Pengajuan izin ' . $student?->name . ' telah direview Coach dengan status ' . $record->status . '.', 'en' => 'The leave request for ' . $student?->name . ' was reviewed by the coach with status ' . $record->status . '.'],
            ['student_leave_id' => (string) $record->id, 'status' => $record->status],
            $record,
        );

        return $record;
    }
}
