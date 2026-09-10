<?php

namespace App\Http\Controllers\Api\V1\Concerns;

use App\Actions\Attendance\ScanStudentAttendanceQr;
use App\Actions\Finance\CreateFinancePaymentAttempt;
use App\Http\Resources\SquadResource;
use App\Http\Resources\StudentTeamMemberResource;
use App\Models\FinanceBill;
use App\Models\Injury;
use App\Models\PlayerAchievement;
use App\Models\PlayerReport;
use App\Models\Student;
use App\Models\StudentAttendanceEntry;
use App\Models\StudentLeaveRequest;
use App\Models\Tournament;
use App\Models\TournamentMatch;
use App\Models\TrainingSession;
use App\Services\InjuryService;
use App\Services\NotificationService;
use App\Support\DocumentStorage;
use App\Support\ImageStorage;
use App\Support\StudentValueLabel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

trait StudentPwaEndpoints
{
    public function studentSsbProfile(Request $request): JsonResponse
    {
        $user = $this->user($request);
        $tenant = $user->tenant()->firstOrFail();

        return $this->success($tenant->only(['id', 'name', 'slug', 'address', 'phone', 'email', 'logo_path']));
    }

    public function studentSessions(Request $request): JsonResponse
    {
        [$user, $student] = $this->studentActor($request);
        $query = $this->studentSessionQuery($student)->with([
            'coachProfile.employee',
            'squad.ageClass',
            'squad.coachAssignments.coachProfile.employee',
            'tournamentTeam',
        ]);

        return $this->success($this->studentSessionPayload($this->paginateOrGet($query, $request)));
    }

    public function studentTeam(Request $request): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $membership = $student->squadMemberships()->where('status', 'active')->with(['squad.ageClass', 'squad.coachAssignments.coachProfile.employee'])->latest('starts_at')->first();

        if ($membership === null || $membership->squad === null) {
            throw $this->notFound('Siswa belum memiliki tim aktif');
        }

        return $this->success(SquadResource::make($membership->squad)->resolve(), 'Data tim siswa berhasil diambil');
    }

    public function studentTeamStudents(Request $request): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $membership = $student->squadMemberships()->where('status', 'active')->latest('starts_at')->first();

        if ($membership === null) {
            throw $this->notFound('Siswa belum memiliki tim aktif');
        }

        $students = Student::query()->where('tenant_id', $student->tenant_id)->whereHas('squadMemberships', fn (Builder $query): Builder => $query->where('squad_id', $membership->squad_id)->where('status', 'active'))->orderBy('name')->get();

        return $this->success(StudentTeamMemberResource::collection($students)->resolve(), 'Daftar siswa dalam tim berhasil diambil');
    }

    public function studentSession(Request $request, string $session): JsonResponse
    {
        [$user, $student] = $this->studentActor($request);
        $trainingSession = $this->studentSessionQuery($student)->whereKey($session)->with([
            'coachProfile.employee',
            'squad.ageClass',
            'squad.coachAssignments.coachProfile.employee',
            'tournamentTeam',
        ])->first();

        if ($trainingSession === null) {
            throw $this->notFound('Session tidak ditemukan');
        }

        return $this->success($this->studentSessionPayload($trainingSession->toArray()));
    }

    private function studentSessionPayload(mixed $payload): mixed
    {
        if (! is_array($payload)) {
            return StudentValueLabel::payload($payload);
        }

        if (array_key_exists('data', $payload) && is_array($payload['data'])) {
            $payload['data'] = array_map($this->normalizeStudentSession(...), $payload['data']);
        } elseif (array_is_list($payload)) {
            $payload = array_map($this->normalizeStudentSession(...), $payload);
        } else {
            $payload = $this->normalizeStudentSession($payload);
        }

        return StudentValueLabel::payload($payload);
    }

    /** @param array<string, mixed> $session */
    private function normalizeStudentSession(array $session): array
    {
        if (($session['coach_profile_id'] ?? null) === null) {
            $sessionDate = substr((string) ($session['session_date'] ?? ''), 0, 10);
            $assignment = collect($session['squad']['coach_assignments'] ?? [])
                ->filter(function (mixed $assignment) use ($sessionDate): bool {
                    if (! is_array($assignment) || ($assignment['is_active'] ?? false) !== true) {
                        return false;
                    }

                    $startsAt = substr((string) ($assignment['starts_at'] ?? ''), 0, 10);
                    $endsAt = ($assignment['ends_at'] ?? null) === null ? null : substr((string) $assignment['ends_at'], 0, 10);

                    return ($startsAt === '' || $startsAt <= $sessionDate)
                        && ($endsAt === null || $endsAt >= $sessionDate);
                })
                ->sortBy(fn (array $assignment): int => ($assignment['assignment_type'] ?? null) === 'head' ? 0 : 1)
                ->first();

            if (is_array($assignment) && isset($assignment['coach_profile_id'], $assignment['coach_profile'])) {
                $session['coach_profile_id'] = $assignment['coach_profile_id'];
                $session['coach_profile'] = $assignment['coach_profile'];
            }
        }

        if (($session['coach_profile_id'] ?? null) === null) {
            unset($session['coach_profile_id'], $session['coach_profile']);
        } elseif (($session['coach_profile'] ?? null) === null) {
            unset($session['coach_profile']);
        }

        if (($session['tournament_team_id'] ?? null) === null) {
            unset($session['tournament_team_id'], $session['tournament_team']);
        } elseif (($session['tournament_team'] ?? null) === null) {
            unset($session['tournament_team']);
        }

        return $session;
    }

    public function studentAttendanceScan(Request $request): JsonResponse
    {
        [$user, $student] = $this->studentActor($request);
        $data = $request->validate(['qr_code' => ['required', 'digits:5']]);
        $entry = app(ScanStudentAttendanceQr::class)($user, $student, $data['qr_code']);

        return $this->success(StudentValueLabel::payload($entry->toArray()), 'Absensi berhasil dicatat', 201);
    }

    public function studentAttendance(Request $request): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $query = StudentAttendanceEntry::query()->where('tenant_id', $student->tenant_id)->where('student_id', $student->id)->with('trainingSession');

        return $this->success(StudentValueLabel::payload($this->paginateOrGet($query, $request)));
    }

    public function studentAttendanceSummary(Request $request): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $rows = StudentAttendanceEntry::query()->where('tenant_id', $student->tenant_id)->where('student_id', $student->id)->select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status');

        return $this->success(['total' => $rows->sum(), 'by_status' => $rows->mapWithKeys(fn (mixed $total, string $status): array => [StudentValueLabel::status($status) => $total])]);
    }

    public function studentLeaves(Request $request): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $this->autoApproveDueLeaves($student->tenant_id);
        $query = StudentLeaveRequest::query()->where('tenant_id', $student->tenant_id)->where('student_id', $student->id);

        return $this->success(StudentValueLabel::payload($this->paginateOrGet($query, $request)));
    }

    public function storeStudentLeave(Request $request): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $data = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string'],
            'attachment' => ['nullable', 'file', 'max:' . DocumentStorage::MAX_SIZE_KB, 'mimetypes:' . implode(',', DocumentStorage::acceptedMimeTypes())],
        ]);
        $leave = StudentLeaveRequest::query()->create([
            'tenant_id' => $student->tenant_id,
            'student_id' => $student->id,
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'reason' => $data['reason'],
            'attachment_path' => isset($data['attachment']) ? DocumentStorage::store($data['attachment'], 'students/leaves') : null,
            'status' => 'submitted',
        ]);
        $notificationService = app(NotificationService::class);
        $notificationService->createForUsers(
            $notificationService->studentReviewers($student),
            'student_leave_submitted',
            ['id' => 'Pengajuan izin siswa baru', 'en' => 'New student leave request'],
            ['id' => $student->name . ' mengajukan izin dari ' . $leave->start_date->toDateString() . ' sampai ' . $leave->end_date->toDateString() . '.', 'en' => $student->name . ' submitted a leave request from ' . $leave->start_date->toDateString() . ' to ' . $leave->end_date->toDateString() . '.'],
            ['student_leave_id' => (string) $leave->id, 'student_id' => (string) $student->id, 'status' => $leave->status],
            $leave,
        );

        return $this->success(StudentValueLabel::payload($leave->toArray()), 'Izin siswa berhasil diajukan', 201);
    }

    public function studentLeave(Request $request, string $leave): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $record = StudentLeaveRequest::query()->where('tenant_id', $student->tenant_id)->where('student_id', $student->id)->whereKey($leave)->first();

        if ($record === null) {
            throw $this->notFound('Izin siswa tidak ditemukan');
        }

        return $this->success(StudentValueLabel::payload($record->toArray()));
    }

    protected function studentAchievementPayload(mixed $payload): mixed
    {
        if (! is_array($payload)) {
            return $payload;
        }

        if (array_key_exists('data', $payload) && is_array($payload['data'])) {
            $payload['data'] = array_map(
                fn (array $record): array => $this->studentAchievementRecordPayload($record),
                $payload['data'],
            );

            return $payload;
        }

        return array_is_list($payload)
            ? array_map(fn (array $record): array => $this->studentAchievementRecordPayload($record), $payload)
            : $this->studentAchievementRecordPayload($payload);
    }

    /** @param array<string, mixed> $record */
    protected function studentAchievementRecordPayload(array $record): array
    {
        $payload = StudentValueLabel::payload($record);
        $payload['certificate_path'] = ImageStorage::temporaryUrl($record['certificate_path'] ?? null);

        return $payload;
    }

    public function studentReports(Request $request): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $query = PlayerReport::query()->where('tenant_id', $student->tenant_id)->where('student_id', $student->id)->with('trainingPeriod');

        return $this->success($this->studentReportPayload($this->paginateOrGet($query, $request)));
    }

    public function studentReport(Request $request, string $report): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $record = PlayerReport::query()->where('tenant_id', $student->tenant_id)->where('student_id', $student->id)->whereKey($report)->first();

        if ($record === null) {
            throw $this->notFound('Rapor tidak ditemukan');
        }

        return $this->success($this->studentReportRecordPayload($record->toArray()));
    }

    protected function studentReportPayload(mixed $payload): mixed
    {
        if (! is_array($payload)) {
            return $payload;
        }

        if (array_key_exists('data', $payload) && is_array($payload['data'])) {
            $payload['data'] = array_map(
                fn (array $record): array => $this->studentReportRecordPayload($record),
                $payload['data'],
            );

            return $payload;
        }

        return array_map(
            fn (array $record): array => $this->studentReportRecordPayload($record),
            $payload,
        );
    }

    /** @param array<string, mixed> $record */
    protected function studentReportRecordPayload(array $record): array
    {
        unset($record['average_score']);
        $record['file_path'] = DocumentStorage::temporaryUrl(
            $record['file_path'] ?? null,
            $record['original_name'] ?? null,
            $record['mime_type'] ?? null,
        );

        return StudentValueLabel::payload($record);
    }

    public function downloadStudentReport(Request $request, string $report): mixed
    {
        [, $student] = $this->studentActor($request);
        $record = PlayerReport::query()->where('tenant_id', $student->tenant_id)->where('student_id', $student->id)->whereKey($report)->first();

        if ($record === null || ! DocumentStorage::exists($record->file_path)) {
            throw $this->notFound('File rapor tidak ditemukan');
        }

        return DocumentStorage::download($record->file_path, $record->original_name, $record->mime_type);
    }

    public function studentAchievements(Request $request): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $query = PlayerAchievement::query()->where('tenant_id', $student->tenant_id)->where(function (Builder $achievementQuery) use ($student): void {
            $achievementQuery
                ->where('student_id', $student->id)
                ->orWhere(function (Builder $teamQuery) use ($student): void {
                    $teamQuery->where('type', PlayerAchievement::TYPE_TEAM)->whereHas('squad.memberships', function (Builder $membershipQuery) use ($student): void {
                        $membershipQuery
                            ->where('student_id', $student->id)
                            ->whereColumn('student_squad_memberships.starts_at', '<=', 'player_achievements.achievement_date')
                            ->where(function (Builder $dateQuery): void {
                                $dateQuery
                                    ->whereNull('student_squad_memberships.ends_at')
                                    ->orWhereColumn('student_squad_memberships.ends_at', '>=', 'player_achievements.achievement_date');
                            });
                    });
                });
        })->with(['achievementType', 'squad']);

        return $this->success($this->studentAchievementPayload($this->paginateOrGet($query, $request)));
    }

    public function studentAchievement(Request $request, string $achievement): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $record = PlayerAchievement::query()->where('tenant_id', $student->tenant_id)->whereKey($achievement)->where(function (Builder $achievementQuery) use ($student): void {
            $achievementQuery
                ->where('student_id', $student->id)
                ->orWhere(function (Builder $teamQuery) use ($student): void {
                    $teamQuery->where('type', PlayerAchievement::TYPE_TEAM)->whereHas('squad.memberships', function (Builder $membershipQuery) use ($student): void {
                        $membershipQuery
                            ->where('student_id', $student->id)
                            ->whereColumn('student_squad_memberships.starts_at', '<=', 'player_achievements.achievement_date')
                            ->where(function (Builder $dateQuery): void {
                                $dateQuery
                                    ->whereNull('student_squad_memberships.ends_at')
                                    ->orWhereColumn('student_squad_memberships.ends_at', '>=', 'player_achievements.achievement_date');
                            });
                    });
                });
        })->with(['achievementType', 'squad'])->first();

        if ($record === null) {
            throw $this->notFound('Prestasi tidak ditemukan');
        }

        return $this->success($this->studentAchievementPayload($record->toArray()));
    }

    public function studentTournaments(Request $request): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $query = Tournament::query()->where('tenant_id', $student->tenant_id)->whereHas('teams.rosters', fn (Builder $q): Builder => $q->where('student_id', $student->id));

        return $this->success(StudentValueLabel::payload($this->paginateOrGet($query, $request)));
    }

    public function studentTournament(Request $request, string $tournament): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $record = Tournament::query()->where('tenant_id', $student->tenant_id)->whereKey($tournament)->whereHas('teams.rosters', fn (Builder $q): Builder => $q->where('student_id', $student->id))->with('teams')->first();

        if ($record === null) {
            throw $this->notFound('Turnamen tidak ditemukan');
        }

        return $this->success(StudentValueLabel::payload($record->toArray()));
    }

    public function studentTournamentSessions(Request $request, string $tournament): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $query = TrainingSession::query()->where('tenant_id', $student->tenant_id)->whereHas('tournamentTeam', fn (Builder $q): Builder => $q->where('tournament_id', $tournament)->whereHas('rosters', fn (Builder $roster): Builder => $roster->where('student_id', $student->id)));

        return $this->success(StudentValueLabel::payload($this->paginateOrGet($query, $request)));
    }

    public function studentTournamentMatches(Request $request, string $tournament): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $query = TournamentMatch::query()->where('tenant_id', $student->tenant_id)->where('tournament_id', $tournament)->whereHas('tournamentTeam.rosters', fn (Builder $q): Builder => $q->where('student_id', $student->id));

        return $this->success(StudentValueLabel::payload($this->paginateOrGet($query, $request)));
    }

    public function studentInjuries(Request $request): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $query = Injury::query()->where('tenant_id', $student->tenant_id)->where('student_id', $student->id)->with('reviewedBy');

        return $this->success(StudentValueLabel::payload($this->paginateOrGet($query, $request)));
    }

    public function studentInjury(Request $request, string $injury): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $record = Injury::query()->where('tenant_id', $student->tenant_id)->where('student_id', $student->id)->whereKey($injury)->with('reviewedBy')->first();

        if ($record === null) {
            throw $this->notFound('Data cedera tidak ditemukan');
        }

        return $this->success(StudentValueLabel::payload($record->toArray()));
    }

    public function storeStudentInjury(Request $request): JsonResponse
    {
        [$user, $student] = $this->studentActor($request);
        $data = $request->validate(['category' => ['required', 'string', 'max:100'], 'detail' => ['required', 'string', 'max:5000']]);
        $record = app(InjuryService::class)->submit($user, $student, $data);

        return $this->success(StudentValueLabel::payload($record->load('reviewedBy')->toArray()), 'Laporan cedera berhasil diajukan', 201);
    }

    public function studentBills(Request $request): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $query = FinanceBill::query()->where('tenant_id', $student->tenant_id)->where('student_id', $student->id)->with('payments');

        return $this->success(StudentValueLabel::payload($this->paginateOrGet($query, $request)));
    }

    public function studentBill(Request $request, string $bill): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $record = FinanceBill::query()->where('tenant_id', $student->tenant_id)->where('student_id', $student->id)->whereKey($bill)->with('payments')->first();

        if ($record === null) {
            throw $this->notFound('Tagihan tidak ditemukan');
        }

        return $this->success(StudentValueLabel::payload($record->toArray()));
    }

    public function storeBillPaymentAttempt(Request $request, string $bill): JsonResponse
    {
        [$user, $student] = $this->studentActor($request);
        $billRecord = FinanceBill::query()->where('tenant_id', $student->tenant_id)->where('student_id', $student->id)->whereKey($bill)->first();

        if ($billRecord === null) {
            throw $this->notFound('Tagihan tidak ditemukan');
        }

        $data = $request->validate(['amount' => ['required', 'numeric', 'gt:0'], 'channel' => ['required', 'string', 'max:30'], 'idempotency_key' => ['required', 'string', 'max:120']]);
        $attempt = app(CreateFinancePaymentAttempt::class)($user, $billRecord, $data);

        return $this->success(StudentValueLabel::payload($attempt->toArray()), 'Permintaan pembayaran berhasil dibuat', 201);
    }
}
