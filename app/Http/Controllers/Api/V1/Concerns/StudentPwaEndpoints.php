<?php

namespace App\Http\Controllers\Api\V1\Concerns;

use App\Actions\Attendance\ScanStudentAttendanceQr;
use App\Actions\Finance\CreateFinancePaymentAttempt;
use App\Models\FinanceBill;
use App\Models\Injury;
use App\Models\PlayerAchievement;
use App\Models\PlayerReport;
use App\Models\StudentAttendanceEntry;
use App\Models\StudentLeaveRequest;
use App\Models\Tournament;
use App\Models\TournamentMatch;
use App\Models\TrainingSession;
use App\Support\DocumentStorage;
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
        $query = $this->studentSessionQuery($student);

        return $this->success($this->paginateOrGet($query, $request));
    }

    public function studentSession(Request $request, string $session): JsonResponse
    {
        [$user, $student] = $this->studentActor($request);
        $trainingSession = $this->studentSessionQuery($student)->whereKey($session)->with('squad', 'tournamentTeam')->first();

        if ($trainingSession === null) {
            throw $this->notFound('Session tidak ditemukan');
        }

        return $this->success($trainingSession->toArray());
    }

    public function studentAttendanceScan(Request $request): JsonResponse
    {
        [$user, $student] = $this->studentActor($request);
        $data = $request->validate(['qr_token' => ['required', 'string']]);
        $entry = app(ScanStudentAttendanceQr::class)($user, $student, $data['qr_token']);

        return $this->success($entry->toArray(), 'Absensi berhasil dicatat', 201);
    }

    public function studentAttendance(Request $request): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $query = StudentAttendanceEntry::query()->where('tenant_id', $student->tenant_id)->where('student_id', $student->id)->with('trainingSession');

        return $this->success($this->paginateOrGet($query, $request));
    }

    public function studentAttendanceSummary(Request $request): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $rows = StudentAttendanceEntry::query()->where('tenant_id', $student->tenant_id)->where('student_id', $student->id)->select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status');

        return $this->success(['total' => $rows->sum(), 'by_status' => $rows]);
    }

    public function studentLeaves(Request $request): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $this->autoApproveDueLeaves($student->tenant_id);
        $query = StudentLeaveRequest::query()->where('tenant_id', $student->tenant_id)->where('student_id', $student->id);

        return $this->success($this->paginateOrGet($query, $request));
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

        return $this->success($leave->toArray(), 'Izin siswa berhasil diajukan', 201);
    }

    public function studentLeave(Request $request, string $leave): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $record = StudentLeaveRequest::query()->where('tenant_id', $student->tenant_id)->where('student_id', $student->id)->whereKey($leave)->first();

        if ($record === null) {
            throw $this->notFound('Izin siswa tidak ditemukan');
        }

        return $this->success($record->toArray());
    }

    public function studentReports(Request $request): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $query = PlayerReport::query()->where('tenant_id', $student->tenant_id)->where('student_id', $student->id)->with('trainingPeriod');

        return $this->success($this->paginateOrGet($query, $request));
    }

    public function studentReport(Request $request, string $report): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $record = PlayerReport::query()->where('tenant_id', $student->tenant_id)->where('student_id', $student->id)->whereKey($report)->first();

        if ($record === null) {
            throw $this->notFound('Raport tidak ditemukan');
        }

        return $this->success($record->toArray());
    }

    public function downloadStudentReport(Request $request, string $report): mixed
    {
        [, $student] = $this->studentActor($request);
        $record = PlayerReport::query()->where('tenant_id', $student->tenant_id)->where('student_id', $student->id)->whereKey($report)->first();

        if ($record === null || ! DocumentStorage::exists($record->file_path)) {
            throw $this->notFound('File raport tidak ditemukan');
        }

        return DocumentStorage::download($record->file_path, $record->original_name, $record->mime_type);
    }

    public function studentAchievements(Request $request): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $query = PlayerAchievement::query()->where('tenant_id', $student->tenant_id)->where('student_id', $student->id)->with('achievementType');

        return $this->success($this->paginateOrGet($query, $request));
    }

    public function studentAchievement(Request $request, string $achievement): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $record = PlayerAchievement::query()->where('tenant_id', $student->tenant_id)->where('student_id', $student->id)->whereKey($achievement)->first();

        if ($record === null) {
            throw $this->notFound('Prestasi tidak ditemukan');
        }

        return $this->success($record->toArray());
    }

    public function studentTournaments(Request $request): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $query = Tournament::query()->where('tenant_id', $student->tenant_id)->whereHas('teams.rosters', fn (Builder $q): Builder => $q->where('student_id', $student->id));

        return $this->success($this->paginateOrGet($query, $request));
    }

    public function studentTournament(Request $request, string $tournament): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $record = Tournament::query()->where('tenant_id', $student->tenant_id)->whereKey($tournament)->whereHas('teams.rosters', fn (Builder $q): Builder => $q->where('student_id', $student->id))->with('teams')->first();

        if ($record === null) {
            throw $this->notFound('Turnamen tidak ditemukan');
        }

        return $this->success($record->toArray());
    }

    public function studentTournamentSessions(Request $request, string $tournament): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $query = TrainingSession::query()->where('tenant_id', $student->tenant_id)->whereHas('tournamentTeam', fn (Builder $q): Builder => $q->where('tournament_id', $tournament)->whereHas('rosters', fn (Builder $roster): Builder => $roster->where('student_id', $student->id)));

        return $this->success($this->paginateOrGet($query, $request));
    }

    public function studentTournamentMatches(Request $request, string $tournament): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $query = TournamentMatch::query()->where('tenant_id', $student->tenant_id)->where('tournament_id', $tournament)->whereHas('tournamentTeam.rosters', fn (Builder $q): Builder => $q->where('student_id', $student->id));

        return $this->success($this->paginateOrGet($query, $request));
    }

    public function studentInjuries(Request $request): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $query = Injury::query()->where('tenant_id', $student->tenant_id)->where('student_id', $student->id)->with('referrals');

        return $this->success($this->paginateOrGet($query, $request));
    }

    public function studentInjury(Request $request, string $injury): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $record = Injury::query()->where('tenant_id', $student->tenant_id)->where('student_id', $student->id)->whereKey($injury)->with('referrals')->first();

        if ($record === null) {
            throw $this->notFound('Data cedera tidak ditemukan');
        }

        return $this->success($record->toArray());
    }

    public function studentBills(Request $request): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $query = FinanceBill::query()->where('tenant_id', $student->tenant_id)->where('student_id', $student->id)->with('payments');

        return $this->success($this->paginateOrGet($query, $request));
    }

    public function studentBill(Request $request, string $bill): JsonResponse
    {
        [, $student] = $this->studentActor($request);
        $record = FinanceBill::query()->where('tenant_id', $student->tenant_id)->where('student_id', $student->id)->whereKey($bill)->with('payments')->first();

        if ($record === null) {
            throw $this->notFound('Tagihan tidak ditemukan');
        }

        return $this->success($record->toArray());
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

        return $this->success($attempt->toArray(), 'Permintaan pembayaran berhasil dibuat', 201);
    }
}
