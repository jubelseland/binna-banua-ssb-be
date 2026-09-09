<?php

namespace App\Actions\Leave;

use App\Exceptions\ApiException;
use App\Models\StudentLeaveRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ReviewStudentLeaveByCoach
{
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

        return DB::transaction(function () use ($leave, $coach, $approve): StudentLeaveRequest {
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
                'auto_approve_at' => $approve ? now()->addMinutes(10) : null,
            ]);

            return $record->refresh();
        });
    }
}
