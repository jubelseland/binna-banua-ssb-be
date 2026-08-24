<?php

namespace App\Repositories\Contracts;

use App\Models\Coach;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ScheduleRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Schedule>
     */
    public function paginateForUser(User $user, array $filters, int $perPage, string $sort): LengthAwarePaginator;

    public function findAccessibleById(User $user, string $id): ?Schedule;

    public function findCoachForUser(User $user): ?Coach;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Schedule;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Schedule $schedule, array $attributes): Schedule;
}
