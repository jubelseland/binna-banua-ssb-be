<?php

namespace App\Http\Controllers\Api\V1\Concerns;

use App\Actions\Leave\ReviewStudentLeaveByCoach;
use App\Exceptions\ApiException;
use App\Jobs\AutoApproveStudentLeave;
use App\Models\CoachAttendanceEntry;
use App\Models\Squad;
use App\Models\Student;
use App\Models\StudentAttendanceEntry;
use App\Models\StudentLeaveRequest;
use App\Models\Tournament;
use App\Models\TournamentMatch;
use App\Models\TournamentTeam;
use App\Models\TrainingSession;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

trait CoachPwaEndpoints
{
    public function coachSessions(Request $request): JsonResponse
    {
        [$user, $coach] = $this->coachActor($request);
        $query = $this->coachSessionQuery($user, $coach);

        return $this->success($this->paginateOrGet($query, $request));
    }

    public function coachSession(Request $request, string $session): JsonResponse
    {
        [$user, $coach] = $this->coachActor($request);
        $record = $this->coachSessionQuery($user, $coach)->whereKey($session)->with('squad', 'tournamentTeam')->first();
        if ($record === null) {
            throw $this->notFound('Session tidak ditemukan');
        }

        return $this->success($record->toArray());
    }

    public function coachCheckIn(Request $request, string $session): JsonResponse
    {
        [$user, $coach] = $this->coachActor($request);
        $record = $this->resolveCoachSession($user, $coach, $session);
        $this->ensureSessionActive($record);
        $data = $this->attendanceInput($request);
        $distance = $this->validateLocation($user, $data);
        $entry = CoachAttendanceEntry::query()->firstOrCreate(['tenant_id' => $user->tenant_id, 'training_session_id' => $record->id, 'coach_profile_id' => $coach->id], ['check_in_at' => now(), 'check_in_latitude' => $data['latitude'], 'check_in_longitude' => $data['longitude'], 'check_in_distance_meters' => $distance, 'check_in_radius_snapshot' => $this->radius($user), 'check_in_selfie_path' => $this->selfiePath($request), 'status' => $this->attendanceStatus($user)]);

        return $this->success($entry->toArray(), 'Check-in Coach berhasil');
    }

    public function coachCheckOut(Request $request, string $session): JsonResponse
    {
        [$user, $coach] = $this->coachActor($request);
        $record = $this->resolveCoachSession($user, $coach, $session);
        $this->ensureSessionActive($record);
        $entry = CoachAttendanceEntry::query()->where('tenant_id', $user->tenant_id)->where('training_session_id', $record->id)->where('coach_profile_id', $coach->id)->first();
        if ($entry === null || $entry->check_in_at === null) {
            throw new ApiException('ATTENDANCE_NOT_STARTED', 'Coach belum check-in', 422);
        }
        $data = $this->attendanceInput($request);
        $distance = $this->validateLocation($user, $data);
        $entry->update(['check_out_at' => now(), 'check_out_latitude' => $data['latitude'], 'check_out_longitude' => $data['longitude'], 'check_out_distance_meters' => $distance, 'check_out_radius_snapshot' => $this->radius($user), 'check_out_selfie_path' => $this->selfiePath($request)]);

        return $this->success($entry->refresh()->toArray(), 'Check-out Coach berhasil');
    }

    public function coachAttendance(Request $request): JsonResponse
    {
        [$user, $coach] = $this->coachActor($request);
        $query = CoachAttendanceEntry::query()->where('tenant_id', $user->tenant_id)->where('coach_profile_id', $coach->id)->with('trainingSession');

        return $this->success($this->paginateOrGet($query, $request));
    }

    public function openStudentAttendance(Request $request, string $session): JsonResponse
    {
        [$user, $coach] = $this->coachActor($request);
        $record = $this->resolveCoachSession($user, $coach, $session);
        $this->ensureSessionActive($record);
        $checkedIn = CoachAttendanceEntry::query()->where('tenant_id', $user->tenant_id)->where('training_session_id', $record->id)->where('coach_profile_id', $coach->id)->whereNotNull('check_in_at')->exists();
        if (! $checkedIn) {
            throw new ApiException('COACH_ATTENDANCE_REQUIRED', 'Coach harus check-in sebelum membuka absensi siswa', 422);
        }
        $record->update(['attendance_opened_at' => now(), 'attendance_opened_by' => $user->id]);

        return $this->success($record->refresh()->toArray(), 'Absensi siswa dibuka');
    }

    public function studentAttendanceQr(Request $request, string $session): JsonResponse
    {
        [$user, $coach] = $this->coachActor($request);
        $record = $this->resolveCoachSession($user, $coach, $session);
        $this->ensureSessionActive($record);
        if ($record->attendance_opened_at === null) {
            throw new ApiException('SESSION_NOT_OPEN', 'Absensi session belum dibuka', 422);
        }

        return $this->success(['qr_token' => $this->encodeQr($record), 'expires_at' => now()->addSeconds(60)->toIso8601String()]);
    }

    public function coachStudentAttendance(Request $request, string $session): JsonResponse
    {
        [$user, $coach] = $this->coachActor($request);
        $record = $this->resolveCoachSession($user, $coach, $session);
        $students = $this->sessionStudents($record);
        $entries = StudentAttendanceEntry::query()->where('tenant_id', $user->tenant_id)->where('training_session_id', $record->id)->get()->keyBy('student_id');

        return $this->success($students->map(fn (Student $student): array => ['student' => $student->toArray(), 'attendance' => $entries->get($student->id)?->toArray()])->values());
    }

    public function updateCoachStudentAttendance(Request $request, string $session, string $student): JsonResponse
    {
        [$user, $coach] = $this->coachActor($request);
        $record = $this->resolveCoachSession($user, $coach, $session);
        $this->ensureSessionActive($record);
        $studentRecord = $this->sessionStudents($record)->firstWhere('id', $student);
        if ($studentRecord === null) {
            throw new ApiException('ATTENDANCE_NOT_ON_ROSTER', 'Siswa tidak terdaftar pada session ini', 422);
        }
        $data = $request->validate(['status' => ['required', 'in:hadir,terlambat,izin,sakit,alpa'], 'notes' => ['nullable', 'string']]);
        $entry = StudentAttendanceEntry::query()->updateOrCreate(['tenant_id' => $user->tenant_id, 'training_session_id' => $record->id, 'student_id' => $studentRecord->id], $data + ['source' => StudentAttendanceEntry::SOURCE_MANUAL, 'checked_at' => now(), 'recorded_by' => $user->id]);

        return $this->success($entry->toArray());
    }

    public function closeStudentAttendance(Request $request, string $session): JsonResponse
    {
        [$user, $coach] = $this->coachActor($request);
        $record = $this->resolveCoachSession($user, $coach, $session);
        $this->ensureSessionActive($record);
        if ($record->attendance_opened_at === null) {
            throw new ApiException('SESSION_NOT_OPEN', 'Absensi session belum dibuka', 422);
        }
        $record->update(['attendance_closed_at' => now()]);

        return $this->success($record->refresh()->toArray(), 'Absensi siswa ditutup');
    }

    public function completeCoachSession(Request $request, string $session): JsonResponse
    {
        [$user, $coach] = $this->coachActor($request);
        $record = $this->resolveCoachSession($user, $coach, $session);
        $this->ensureSessionActive($record);
        $record->update(['status' => TrainingSession::STATUS_COMPLETED]);

        return $this->success($record->refresh()->toArray(), 'Session berhasil diselesaikan');
    }

    public function coachSquads(Request $request): JsonResponse
    {
        [$user, $coach] = $this->coachActor($request);
        $query = Squad::query()->where('tenant_id', $user->tenant_id)->whereHas('coachAssignments', fn (Builder $q): Builder => $q->where('coach_profile_id', $coach->id)->where('is_active', true));

        return $this->success($this->paginateOrGet($query, $request));
    }

    public function coachSquad(Request $request, string $squad): JsonResponse
    {
        [$user, $coach] = $this->coachActor($request);
        $record = Squad::query()->where('tenant_id', $user->tenant_id)->whereKey($squad)->whereHas('coachAssignments', fn (Builder $q): Builder => $q->where('coach_profile_id', $coach->id)->where('is_active', true))->first();
        if ($record === null) {
            throw $this->notFound('Squad tidak ditemukan');
        }

        return $this->success($record->toArray());
    }

    public function coachSquadStudents(Request $request, string $squad): JsonResponse
    {
        $record = $this->coachSquadRecord($request, $squad);

        return $this->success($record->memberships()->where('status', 'active')->with('student')->get()->pluck('student')->filter()->values()->toArray());
    }

    public function coachStudentLeaves(Request $request): JsonResponse
    {
        [$user, $coach] = $this->coachActor($request);
        $query = StudentLeaveRequest::query()->where('tenant_id', $user->tenant_id)->whereHas('student.squadMemberships', fn (Builder $q): Builder => $q->where('status', 'active')->whereHas('squad.coachAssignments', fn (Builder $a): Builder => $a->where('coach_profile_id', $coach->id)->where('is_active', true)));

        return $this->success($this->paginateOrGet($query, $request));
    }

    public function coachStudentLeave(Request $request, string $leave): JsonResponse
    {
        $record = $this->coachLeaveRecord($request, $leave);

        return $this->success($record->toArray());
    }

    public function approveStudentLeave(Request $request, string $leave): JsonResponse
    {
        [$user] = $this->coachActor($request);
        $record = app(ReviewStudentLeaveByCoach::class)($this->coachLeaveRecord($request, $leave), $user, true);
        AutoApproveStudentLeave::dispatch((string) $record->id)->delay(now()->addMinutes(10));

        return $this->success($record->refresh()->toArray());
    }

    public function rejectStudentLeave(Request $request, string $leave): JsonResponse
    {
        [$user] = $this->coachActor($request);
        $record = app(ReviewStudentLeaveByCoach::class)($this->coachLeaveRecord($request, $leave), $user, false);

        return $this->success($record->refresh()->toArray());
    }

    public function coachTournaments(Request $request): JsonResponse
    {
        [$user, $coach] = $this->coachActor($request);
        $query = Tournament::query()->where('tenant_id', $user->tenant_id)->whereHas('teams.squad.coachAssignments', fn (Builder $q): Builder => $q->where('coach_profile_id', $coach->id)->where('is_active', true));

        return $this->success($this->paginateOrGet($query, $request));
    }

    public function coachTournament(Request $request, string $tournament): JsonResponse
    {
        [$user, $coach] = $this->coachActor($request);
        $record = Tournament::query()->where('tenant_id', $user->tenant_id)->whereKey($tournament)->whereHas('teams.squad.coachAssignments', fn (Builder $q): Builder => $q->where('coach_profile_id', $coach->id)->where('is_active', true))->with('teams')->first();
        if ($record === null) {
            throw $this->notFound('Turnamen tidak ditemukan');
        }

        return $this->success($record->toArray());
    }

    public function coachTournamentTeams(Request $request, string $tournament): JsonResponse
    {
        [$user, $coach] = $this->coachActor($request);
        $query = TournamentTeam::query()->where('tenant_id', $user->tenant_id)->where('tournament_id', $tournament)->whereHas('squad.coachAssignments', fn (Builder $q): Builder => $q->where('coach_profile_id', $coach->id)->where('is_active', true));

        return $this->success($this->paginateOrGet($query, $request));
    }

    public function coachTournamentMatches(Request $request, string $tournament): JsonResponse
    {
        [$user, $coach] = $this->coachActor($request);
        $query = TournamentMatch::query()->where('tenant_id', $user->tenant_id)->where('tournament_id', $tournament)->whereHas('tournamentTeam.squad.coachAssignments', fn (Builder $q): Builder => $q->where('coach_profile_id', $coach->id)->where('is_active', true));

        return $this->success($this->paginateOrGet($query, $request));
    }
}
