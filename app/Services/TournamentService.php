<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\ApiException;
use App\Models\Student;
use App\Models\Tournament;
use App\Models\TournamentParticipant;
use App\Models\TournamentResult;
use App\Models\User;
use App\Notifications\TournamentResultRecordedNotification;
use App\Repositories\Contracts\StudentRepositoryInterface;
use App\Repositories\Contracts\TournamentParticipantRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use App\Repositories\Contracts\TournamentResultRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class TournamentService
{
    public function __construct(
        private TournamentRepositoryInterface $tournaments,
        private TournamentParticipantRepositoryInterface $participants,
        private TournamentResultRepositoryInterface $results,
        private StudentRepositoryInterface $students,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Tournament>
     */
    public function paginate(User $user, array $filters): LengthAwarePaginator
    {
        $this->ensureTenant($user);
        $this->ensureRole($user, UserRole::Admin);

        return $this->tournaments->paginateForAdmin(
            $user,
            $filters,
            (int) ($filters['per_page'] ?? 15),
            (string) ($filters['sort'] ?? '-start_date'),
        );
    }

    /** @param array<string, mixed> $attributes */
    public function create(User $user, array $attributes): Tournament
    {
        $this->ensureTenant($user);
        $this->ensureRole($user, UserRole::Admin);

        return $this->tournaments->create([
            ...$attributes,
            'tenant_id' => $user->tenant_id,
            'status' => $attributes['status'] ?? 'upcoming',
        ]);
    }

    /** @param array<string, mixed> $attributes */
    public function assignParticipant(User $user, string $tournamentId, array $attributes): TournamentParticipant
    {
        $this->ensureTenant($user);
        $this->ensureRole($user, UserRole::Admin);
        $tournament = $this->tournaments->findForAdmin($user, $tournamentId);

        if ($tournament === null) {
            throw $this->tournamentNotFound();
        }

        $student = $this->students->findByTenant($user, (string) $attributes['student_id']);

        if ($student === null) {
            throw $this->studentNotFound();
        }

        if ($this->participants->findByTournamentStudent($tournament, (string) $student->getKey()) !== null) {
            throw new ApiException('RESOURCE_CONFLICT', 'Siswa sudah terdaftar di turnamen ini', 409);
        }

        return $this->participants->create($tournament, [
            'student_id' => $student->getKey(),
            'team_name' => $attributes['team_name'] ?? null,
        ]);
    }

    /** @param array<string, mixed> $attributes */
    public function recordResult(User $user, string $tournamentId, array $attributes): TournamentResult
    {
        $this->ensureTenant($user);
        $this->ensureRole($user, UserRole::Admin, UserRole::Pelatih);
        $tournament = $this->tournaments->findForResults($user, $tournamentId);

        if ($tournament === null) {
            throw $this->tournamentNotFound();
        }

        $studentId = (string) $attributes['student_id'];
        $participant = $this->participants->findByTournamentStudent($tournament, $studentId);

        if ($participant === null) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Siswa belum terdaftar di turnamen ini', 404);
        }

        if ($user->role === UserRole::Pelatih && ! $this->participants->hasCoachRelation($user, $tournament, $studentId)) {
            throw new ApiException('FORBIDDEN_ROLE', 'Pelatih hanya dapat mencatat hasil siswa yang terkait kelompoknya', 403);
        }

        return DB::transaction(function () use ($tournament, $attributes): TournamentResult {
            $result = $this->results->create($tournament, $attributes);
            $this->notifyResult($result);

            return $result;
        });
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, TournamentResult>
     */
    public function paginateResults(User $user, string $tournamentId, array $filters): LengthAwarePaginator
    {
        $this->ensureTenant($user);
        $this->ensureRole($user, UserRole::Admin, UserRole::Pelatih, UserRole::OrangTua, UserRole::Siswa);
        $tournament = $this->tournaments->findForResults($user, $tournamentId);

        if ($tournament === null) {
            throw $this->tournamentNotFound();
        }

        return $this->results->paginateForTournament(
            $user,
            $tournament,
            $filters,
            (int) ($filters['per_page'] ?? 15),
            (string) ($filters['sort'] ?? '-match_date'),
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, TournamentResult>
     */
    public function paginateStudentResults(User $user, string $studentId, array $filters): LengthAwarePaginator
    {
        $this->ensureTenant($user);
        $this->ensureRole($user, UserRole::Admin, UserRole::Pelatih, UserRole::OrangTua, UserRole::Siswa);
        $student = $this->students->findAccessibleById($user, $studentId);

        if ($student === null) {
            throw $this->studentNotFound();
        }

        return $this->results->paginateForStudent(
            $user,
            $student,
            $filters,
            (int) ($filters['per_page'] ?? 15),
            (string) ($filters['sort'] ?? '-match_date'),
        );
    }

    private function notifyResult(TournamentResult $result): void
    {
        $student = $result->student;

        if (! $student instanceof Student) {
            return;
        }

        $recipients = $student->parents
            ->filter(fn (User $parent): bool => $parent->role === UserRole::OrangTua)
            ->unique(fn (User $recipient): string => (string) $recipient->getKey());

        if ($student->user instanceof User) {
            $recipients->push($student->user);
        }

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new TournamentResultRecordedNotification($result));
        }
    }

    private function ensureTenant(User $user): void
    {
        if ($user->tenant_id === null) {
            throw new ApiException('FORBIDDEN_ROLE', 'Akun belum terhubung ke SSB', 403);
        }
    }

    private function ensureRole(User $user, UserRole ...$roles): void
    {
        if (! in_array($user->role, $roles, true)) {
            throw new ApiException('FORBIDDEN_ROLE', 'Anda tidak memiliki akses ke modul turnamen', 403);
        }
    }

    private function tournamentNotFound(): ApiException
    {
        return new ApiException('RESOURCE_NOT_FOUND', 'Turnamen tidak ditemukan', 404);
    }

    private function studentNotFound(): ApiException
    {
        return new ApiException('RESOURCE_NOT_FOUND', 'Siswa tidak ditemukan', 404);
    }
}
