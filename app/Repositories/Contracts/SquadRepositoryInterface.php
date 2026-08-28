<?php

namespace App\Repositories\Contracts;

use App\Models\Squad;
use App\Models\StudentSquadMembership;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface SquadRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Squad>
     */
    public function paginateForTenant(User $user, array $filters, int $perPage, string $sort): LengthAwarePaginator;

    public function findByTenant(User $user, string $id): ?Squad;

    /** @return LengthAwarePaginator<int, StudentSquadMembership> */
    public function playersForSquad(Squad $squad, int $perPage): LengthAwarePaginator;

    /** @return Collection<int, Squad> */
    public function forTrainingPeriod(string $tenantId, string $trainingPeriodId): Collection;

    public function activeMemberCount(Squad $squad): int;
}
