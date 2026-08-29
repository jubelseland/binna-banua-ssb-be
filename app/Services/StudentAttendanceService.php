<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\CoachProfile;
use App\Models\Student;
use App\Models\StudentAttendanceEntry;
use App\Models\TrainingSession;
use App\Models\User;
use App\Repositories\Contracts\SquadMembershipRepositoryInterface;
use App\Repositories\Contracts\StudentAttendanceEntryRepositoryInterface;
use App\Repositories\Contracts\StudentRepositoryInterface;
use App\Repositories\Contracts\TrainingSessionRepositoryInterface;
use DateTimeInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentAttendanceService
{
    public function __construct(
        private StudentAttendanceEntryRepositoryInterface $entries,
        private TrainingSessionRepositoryInterface $sessions,
        private SquadMembershipRepositoryInterface $memberships,
        private StudentRepositoryInterface $students,
        private TrainingSessionGenerator $generator,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function scan(User $user, string $sessionId, array $attributes): StudentAttendanceEntry
    {
        return DB::transaction(function () use ($user, $sessionId, $attributes): StudentAttendanceEntry {
            [$session, $student] = $this->prepareRecord($user, $sessionId, $attributes['student_id']);

            $existing = $this->entries->findBySessionAndStudent((string) $session->id, (string) $student->id);

            if ($existing !== null) {
                return $existing->load(['student', 'trainingSession.squad', 'recorder']);
            }

            return $this->entries->create([
                'tenant_id' => $user->tenant_id,
                'training_session_id' => $session->id,
                'student_id' => $student->id,
                'status' => $attributes['status'] ?? StudentAttendanceEntry::STATUS_HADIR,
                'source' => StudentAttendanceEntry::SOURCE_BARCODE,
                'checked_at' => now(),
                'recorded_by' => $user->id,
                'notes' => $attributes['notes'] ?? null,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function manual(User $user, string $sessionId, array $attributes): StudentAttendanceEntry
    {
        return DB::transaction(function () use ($user, $sessionId, $attributes): StudentAttendanceEntry {
            [$session, $student] = $this->prepareRecord($user, $sessionId, $attributes['student_id']);

            if ($this->entries->findBySessionAndStudent((string) $session->id, (string) $student->id) !== null) {
                throw new ApiException('ATTENDANCE_ALREADY_RECORDED', 'Absensi siswa pada sesi ini sudah tercatat', 409);
            }

            return $this->entries->create([
                'tenant_id' => $user->tenant_id,
                'training_session_id' => $session->id,
                'student_id' => $student->id,
                'status' => $attributes['status'],
                'source' => StudentAttendanceEntry::SOURCE_MANUAL,
                'checked_at' => now(),
                'recorded_by' => $user->id,
                'notes' => $attributes['notes'] ?? null,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function correct(User $user, string $id, array $attributes): StudentAttendanceEntry
    {
        $this->ensureTenant($user);

        $entry = $this->entries->findByTenant($user, $id);

        if ($entry === null || ! $user->can('update', $entry)) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Absensi tidak ditemukan', 404);
        }

        $this->assertCanRecordOnSession($user, $entry->trainingSession ?? $this->requireSession($user, (string) $entry->training_session_id));

        return $this->entries->update($entry, $attributes);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{counts: array<string, int>, from: string, to: string}
     */
    public function studentSummary(User $user, array $filters): array
    {
        $student = $this->requireStudentViewer($user);
        [$from, $to] = $this->range((string) $user->tenant_id, $filters);

        return [
            'counts' => $this->entries->statusCounts((string) $user->tenant_id, [
                'student_id' => $student->id,
                'from' => $from,
                'to' => $to,
            ]),
            'from' => $from,
            'to' => $to,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, StudentAttendanceEntry>
     */
    public function studentHistory(User $user, array $filters): LengthAwarePaginator
    {
        $student = $this->requireStudentViewer($user);

        return $this->entries->paginateForStudent(
            (string) $user->tenant_id,
            (string) $student->id,
            $filters,
            (int) ($filters['per_page'] ?? 15),
        );
    }

    /**
     * @return Collection<int, TrainingSession>
     */
    public function coachToday(User $user): Collection
    {
        $this->ensureTenant($user);

        if (! $user->can('record', StudentAttendanceEntry::class)) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin melihat sesi absensi', 403);
        }

        $profile = $this->coachProfile($user);

        if ($profile === null) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Akun pelatih belum memiliki profil kepelatihan', 404);
        }

        $today = $this->generator->tenantToday((string) $user->tenant_id);
        $sessions = $this->sessions->forCoachInRange((string) $user->tenant_id, (string) $profile->id, $today, $today);
        $recorded = $this->entries->recordedCountsBySessionIds(
            array_values($sessions->pluck('id')->map(fn (mixed $id): string => (string) $id)->all()),
        );

        return $sessions->map(function (TrainingSession $session) use ($recorded): TrainingSession {
            $session->setAttribute('roster_count', $this->memberships->activeForSquad((string) $session->squad_id)->count());
            $session->setAttribute('recorded_count', $recorded[(string) $session->id] ?? 0);

            return $session;
        });
    }

    /**
     * @return array{session: TrainingSession, roster: Collection<int, array{student: Student|null, attendance: StudentAttendanceEntry|null}>}
     */
    public function roster(User $user, string $sessionId): array
    {
        $this->ensureTenant($user);
        $session = $this->requireSession($user, $sessionId);
        $this->assertCanViewRoster($user, $session);

        $entries = $this->entries->forSession((string) $session->id)->keyBy(fn (StudentAttendanceEntry $entry): string => (string) $entry->student_id);

        $roster = $this->memberships->activeForSquad((string) $session->squad_id)
            ->map(function ($membership) use ($entries): array {
                /** @var Student|null $student */
                $student = $membership->student;

                return [
                    'student' => $student,
                    'attendance' => $student !== null ? ($entries->get((string) $student->id) ?? null) : null,
                ];
            });

        return ['session' => $session, 'roster' => $roster];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{counts: array<string, int>, from: string, to: string}
     */
    public function adminSummary(User $user, array $filters): array
    {
        $this->ensureTenant($user);

        if (! $user->can('viewSummary', StudentAttendanceEntry::class)) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin melihat rekap absensi', 403);
        }

        [$from, $to] = $this->range((string) $user->tenant_id, $filters);

        return [
            'counts' => $this->entries->statusCounts((string) $user->tenant_id, array_merge($filters, [
                'from' => $from,
                'to' => $to,
            ])),
            'from' => $from,
            'to' => $to,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function exportCsv(User $user, array $filters): StreamedResponse
    {
        $this->ensureTenant($user);

        if (! $user->can('viewSummary', StudentAttendanceEntry::class)) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin mengekspor absensi', 403);
        }

        $filename = 'rekap-absensi-pemain-' . now()->format('Ymd-His') . '.csv';
        $tenantId = (string) $user->tenant_id;

        return response()->streamDownload(function () use ($tenantId, $filters): void {
            $handle = fopen('php://output', 'wb');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Tanggal sesi',
                'Squad',
                'Nama siswa',
                'Status',
                'Sumber',
                'Catatan',
                'Dicatat oleh',
                'Waktu dicatat',
            ], ';', '"', '');

            foreach ($this->entries->lazyForExport($tenantId, $filters) as $entry) {
                fputcsv($handle, [
                    $this->formatDate($entry->trainingSession?->session_date),
                    $entry->trainingSession?->squad?->name,
                    $entry->student?->name,
                    $entry->status,
                    $entry->source,
                    $entry->notes,
                    $entry->recorder?->name,
                    $this->formatTimestamp($entry->checked_at),
                ], ';', '"', '');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /**
     * @return array{0: TrainingSession, 1: Student}
     */
    private function prepareRecord(User $user, string $sessionId, mixed $studentId): array
    {
        $this->ensureTenant($user);
        $session = $this->requireSession($user, $sessionId);
        $this->assertCanRecordOnSession($user, $session);
        $this->assertSessionOpen($session);

        $student = $this->students->findByTenant($user, (string) $studentId);

        if ($student === null) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Siswa tidak ditemukan pada SSB ini', 404);
        }

        if (! $this->memberships->studentIsActiveOnSquad((string) $student->id, (string) $session->squad_id)) {
            throw new ApiException('ATTENDANCE_NOT_ON_ROSTER', 'Siswa bukan anggota roster sesi ini', 422);
        }

        return [$session, $student];
    }

    private function assertSessionOpen(TrainingSession $session): void
    {
        if ($session->status === TrainingSession::STATUS_CANCELLED) {
            throw new ApiException('ATTENDANCE_SESSION_CANCELLED', 'Sesi latihan dibatalkan, absensi tidak dapat dicatat', 422);
        }

        if ($session->status === TrainingSession::STATUS_COMPLETED) {
            throw new ApiException('ATTENDANCE_SESSION_CLOSED', 'Sesi latihan sudah selesai, gunakan koreksi untuk mengubah absensi', 422);
        }

        if ($session->status !== TrainingSession::STATUS_SCHEDULED) {
            throw new ApiException('ATTENDANCE_SESSION_CLOSED', 'Sesi latihan tidak dapat diabsen', 422);
        }
    }

    private function assertCanRecordOnSession(User $user, TrainingSession $session): void
    {
        if (! $user->can('record', StudentAttendanceEntry::class)) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin mencatat absensi', 403);
        }

        if (
            $user->hasRole('admin')
            || $user->hasPermission('staff.attendance.manage')
            || $user->hasPermission('staff.attendance.view')
        ) {
            return;
        }

        $profile = $this->coachProfile($user);

        if ($profile === null || (string) $session->coach_profile_id !== (string) $profile->id) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Sesi latihan tidak ditemukan', 404);
        }
    }

    private function assertCanViewRoster(User $user, TrainingSession $session): void
    {
        if (
            $user->hasRole('admin')
            || $user->hasPermission('staff.attendance.view')
            || $user->hasPermission('staff.attendance.manage')
        ) {
            return;
        }

        $this->assertCanRecordOnSession($user, $session);
    }

    private function requireSession(User $user, string $sessionId): TrainingSession
    {
        $session = $this->sessions->findByTenant($user, $sessionId);

        if ($session === null) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Sesi latihan tidak ditemukan', 404);
        }

        return $session;
    }

    private function requireStudentViewer(User $user): Student
    {
        $this->ensureTenant($user);

        if (! $user->can('viewOwn', StudentAttendanceEntry::class)) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin melihat absensi siswa', 403);
        }

        $student = $user->student;

        if ($student === null) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Akun ini tidak terhubung dengan data siswa', 404);
        }

        return $student;
    }

    private function coachProfile(User $user): ?CoachProfile
    {
        $user->loadMissing('employee.coachProfile');
        $profile = $user->employee?->coachProfile;

        return $profile instanceof CoachProfile ? $profile : null;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{0: string, 1: string}
     */
    private function range(string $tenantId, array $filters): array
    {
        $today = $this->generator->tenantToday($tenantId);
        $from = $filters['from'] ?? $today;
        $to = $filters['to'] ?? $today;

        return [$from, $to];
    }

    private function ensureTenant(User $user): void
    {
        if ($user->tenant_id === null) {
            throw new ApiException('FORBIDDEN_ROLE', 'Akun belum terhubung ke SSB', 403);
        }
    }

    private function formatDate(mixed $value): ?string
    {
        return $value instanceof DateTimeInterface ? $value->format('Y-m-d') : ($value === null ? null : (string) $value);
    }

    private function formatTimestamp(mixed $value): ?string
    {
        return $value instanceof DateTimeInterface ? $value->format(DateTimeInterface::ATOM) : ($value === null ? null : (string) $value);
    }
}
