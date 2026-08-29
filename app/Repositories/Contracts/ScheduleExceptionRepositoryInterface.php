<?php

namespace App\Repositories\Contracts;

use App\Models\ScheduleException;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ScheduleExceptionRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, ScheduleException>
     */
    public function paginateForTenant(User $user, array $filters, int $perPage, string $sort): LengthAwarePaginator;

    public function findByTenant(User $user, string $id): ?ScheduleException;

    public function hasCancel(string $templateId, string $date): bool;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): ScheduleException;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(ScheduleException $exception, array $attributes): ScheduleException;
}
