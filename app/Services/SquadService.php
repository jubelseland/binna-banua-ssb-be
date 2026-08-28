<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\AgeGroup;
use App\Models\Squad;
use App\Models\StudentSquadMembership;
use App\Models\User;
use App\Repositories\Contracts\AgeGroupRepositoryInterface;
use App\Repositories\Contracts\SquadRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class SquadService
{
    public function __construct(
        private SquadRepositoryInterface $squads,
        private AgeGroupRepositoryInterface $ageGroups,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, AgeGroup>
     */
    public function paginateAgeGroups(User $user, array $filters): LengthAwarePaginator
    {
        $this->ensureTenant($user);
        $this->ensureCanView($user);

        return $this->ageGroups->paginateForTenant(
            $user,
            $filters,
            (int) ($filters['per_page'] ?? 15),
            (string) ($filters['sort'] ?? 'code'),
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Squad>
     */
    public function paginate(User $user, array $filters): LengthAwarePaginator
    {
        $this->ensureTenant($user);
        $this->ensureCanView($user);

        return $this->squads->paginateForTenant(
            $user,
            $filters,
            (int) ($filters['per_page'] ?? 15),
            (string) ($filters['sort'] ?? 'name'),
        );
    }

    public function find(User $user, string $id): Squad
    {
        $this->ensureTenant($user);
        $this->ensureCanView($user);
        $squad = $this->squads->findByTenant($user, $id);

        if ($squad === null) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Squad tidak ditemukan', 404);
        }

        return $squad;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, StudentSquadMembership>
     */
    public function players(User $user, string $id, array $filters): LengthAwarePaginator
    {
        $squad = $this->find($user, $id);

        if (! $user->can('viewPlayers', $squad)) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin melihat roster squad', 403);
        }

        return $this->squads->playersForSquad($squad, (int) ($filters['per_page'] ?? 25));
    }

    /**
     * Squad history of the signed in student account.
     *
     * @return Collection<int, StudentSquadMembership>
     */
    public function forStudentAccount(User $user): Collection
    {
        $this->ensureTenant($user);

        if (! $user->hasPermission('student.squad.view')) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin melihat squad siswa', 403);
        }

        $student = $user->student;

        if ($student === null) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Akun ini tidak terhubung dengan data siswa', 404);
        }

        return $student->squadMemberships()
            ->with('squad.ageGroup')
            ->orderByDesc('starts_at')
            ->get();
    }

    private function ensureTenant(User $user): void
    {
        if ($user->tenant_id === null) {
            throw new ApiException('FORBIDDEN_ROLE', 'Akun belum terhubung ke SSB', 403);
        }
    }

    private function ensureCanView(User $user): void
    {
        if (! $user->can('viewAny', Squad::class)) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin melihat data squad', 403);
        }
    }
}
