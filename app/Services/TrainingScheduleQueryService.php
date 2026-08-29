<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\CoachProfile;
use App\Models\StudentSquadMembership;
use App\Models\TrainingSession;
use App\Models\User;
use App\Repositories\Contracts\CalendarEventRepositoryInterface;
use App\Repositories\Contracts\TrainingSessionRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class TrainingScheduleQueryService
{
    public function __construct(
        private TrainingSessionRepositoryInterface $sessions,
        private CalendarEventRepositoryInterface $calendar,
        private TrainingSessionGenerator $generator,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array{sessions: Collection<int, TrainingSession>, calendar_events: Collection<int, mixed>, from: string, to: string, timezone: string}
     */
    public function forStudent(User $user, array $filters): array
    {
        $this->ensureTenant($user);

        if (! $user->hasPermission('student.schedule.view')) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin melihat jadwal siswa', 403);
        }

        $student = $user->student;

        if ($student === null) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Akun ini tidak terhubung dengan data siswa', 404);
        }

        $squadIds = StudentSquadMembership::query()
            ->where('student_id', $student->id)
            ->active()
            ->pluck('squad_id')
            ->map(fn (mixed $id): string => (string) $id)
            ->all();

        return $this->bundle(
            (string) $user->tenant_id,
            $filters,
            $this->sessions->forSquadsInRange((string) $user->tenant_id, array_values($squadIds), ...$this->range((string) $user->tenant_id, $filters)),
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{sessions: Collection<int, TrainingSession>, calendar_events: Collection<int, mixed>, from: string, to: string, timezone: string}
     */
    public function forCoach(User $user, array $filters): array
    {
        $this->ensureTenant($user);

        if (! $user->hasPermission('coach.schedule.view')) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin melihat jadwal pelatih', 403);
        }

        $coachProfile = $this->coachProfile($user);

        if ($coachProfile === null) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Akun pelatih belum memiliki profil kepelatihan', 404);
        }

        return $this->bundle(
            (string) $user->tenant_id,
            $filters,
            $this->sessions->forCoachInRange((string) $user->tenant_id, (string) $coachProfile->id, ...$this->range((string) $user->tenant_id, $filters)),
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, TrainingSession>
     */
    public function forStaff(User $user, array $filters): LengthAwarePaginator
    {
        $this->ensureTenant($user);

        if (! $user->hasPermission('staff.schedule.view') && ! $user->hasRole('admin')) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin melihat jadwal staff', 403);
        }

        return $this->sessions->paginateForTenant(
            $user,
            $filters,
            (int) ($filters['per_page'] ?? 15),
            (string) ($filters['sort'] ?? 'session_date'),
        );
    }

    public function show(User $user, string $id): TrainingSession
    {
        $this->ensureTenant($user);

        $session = $this->sessions->findByTenant($user, $id);

        if ($session === null || ! $this->canViewSession($user, $session)) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Sesi latihan tidak ditemukan', 404);
        }

        return $session;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  Collection<int, TrainingSession>  $sessions
     * @return array{sessions: Collection<int, TrainingSession>, calendar_events: Collection<int, mixed>, from: string, to: string, timezone: string}
     */
    private function bundle(string $tenantId, array $filters, Collection $sessions): array
    {
        [$from, $to] = $this->range($tenantId, $filters);

        return [
            'sessions' => $sessions,
            'calendar_events' => $this->calendar->inRange($tenantId, $from, $to),
            'from' => $from,
            'to' => $to,
            'timezone' => $this->generator->timezone($tenantId),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{0: string, 1: string}
     */
    private function range(string $tenantId, array $filters): array
    {
        $timezone = $this->generator->timezone($tenantId);
        $today = CarbonImmutable::parse($this->generator->tenantToday($tenantId), $timezone);

        if (($filters['scope'] ?? null) === 'week') {
            return [$today->startOfWeek(CarbonImmutable::MONDAY)->toDateString(), $today->endOfWeek(CarbonImmutable::SUNDAY)->toDateString()];
        }

        $date = $filters['date'] ?? $today->toDateString();

        return [$date, $date];
    }

    private function canViewSession(User $user, TrainingSession $session): bool
    {
        if ($user->hasPermission('staff.schedule.view') || $user->hasRole('admin')) {
            return true;
        }

        if ($user->hasPermission('coach.schedule.view')) {
            $coachProfile = $this->coachProfile($user);

            return $coachProfile !== null && (string) $session->coach_profile_id === (string) $coachProfile->id;
        }

        if ($user->hasPermission('student.schedule.view') && $user->student !== null) {
            return StudentSquadMembership::query()
                ->where('student_id', $user->student->id)
                ->where('squad_id', $session->squad_id)
                ->active()
                ->exists();
        }

        return false;
    }

    private function coachProfile(User $user): ?CoachProfile
    {
        $user->loadMissing('employee.coachProfile');

        $profile = $user->employee?->coachProfile;

        return $profile instanceof CoachProfile ? $profile : null;
    }

    private function ensureTenant(User $user): void
    {
        if ($user->tenant_id === null) {
            throw new ApiException('FORBIDDEN_ROLE', 'Akun belum terhubung ke SSB', 403);
        }
    }
}
