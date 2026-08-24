<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\ApiException;
use App\Models\Schedule;
use App\Models\User;
use App\Repositories\Contracts\ScheduleRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ScheduleService
{
    public function __construct(
        private ScheduleRepositoryInterface $schedules,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Schedule>
     */
    public function paginate(User $user, array $filters): LengthAwarePaginator
    {
        $this->ensureTenant($user);
        $this->ensureRole($user, UserRole::Admin, UserRole::Pelatih);

        return $this->schedules->paginateForUser(
            $user,
            $filters,
            (int) ($filters['per_page'] ?? 15),
            (string) ($filters['sort'] ?? '-session_date'),
        );
    }

    public function getById(User $user, string $id): Schedule
    {
        $this->ensureTenant($user);
        $this->ensureRole($user, UserRole::Admin, UserRole::Pelatih);

        $schedule = $this->schedules->findAccessibleById($user, $id);

        if ($schedule === null) {
            throw $this->notFound();
        }

        return $schedule;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(User $user, array $attributes): Schedule
    {
        $this->ensureTenant($user);
        $this->ensureRole($user, UserRole::Admin, UserRole::Pelatih);

        $attributes = $this->applyCoachOwnership($user, $attributes);

        return $this->schedules->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(User $user, string $id, array $attributes): Schedule
    {
        $this->ensureTenant($user);
        $this->ensureRole($user, UserRole::Admin, UserRole::Pelatih);

        $schedule = $this->schedules->findAccessibleById($user, $id);

        if ($schedule === null) {
            throw $this->notFound();
        }

        return $this->schedules->update($schedule, $this->applyCoachOwnership($user, $attributes));
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function applyCoachOwnership(User $user, array $attributes): array
    {
        if ($user->role !== UserRole::Pelatih) {
            return $attributes;
        }

        $coach = $this->schedules->findCoachForUser($user);

        if ($coach === null) {
            throw new ApiException(
                errorCode: 'FORBIDDEN_ROLE',
                message: 'Akun pelatih belum memiliki data pelatih',
                status: 403,
            );
        }

        $attributes['coach_id'] = $coach->getKey();

        return $attributes;
    }

    private function ensureTenant(User $user): void
    {
        if ($user->tenant_id === null) {
            throw new ApiException(
                errorCode: 'FORBIDDEN_ROLE',
                message: 'Akun belum terhubung ke SSB',
                status: 403,
            );
        }
    }

    private function ensureRole(User $user, UserRole ...$roles): void
    {
        if (! in_array($user->role, $roles, true)) {
            throw new ApiException(
                errorCode: 'FORBIDDEN_ROLE',
                message: 'Anda tidak memiliki akses ke modul jadwal',
                status: 403,
            );
        }
    }

    private function notFound(): ApiException
    {
        return new ApiException(
            errorCode: 'RESOURCE_NOT_FOUND',
            message: 'Jadwal latihan tidak ditemukan',
            status: 404,
        );
    }
}
