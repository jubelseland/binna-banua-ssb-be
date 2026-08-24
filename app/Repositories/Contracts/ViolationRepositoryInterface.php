<?php

namespace App\Repositories\Contracts;

use App\Models\User;
use App\Models\Violation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ViolationRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Violation>
     */
    public function paginateForUser(User $user, array $filters, int $perPage, string $sort): LengthAwarePaginator;

    public function findAccessibleById(User $user, string $id): ?Violation;

    /** @param array<string, mixed> $attributes */
    public function create(array $attributes): Violation;

    /** @param array<string, mixed> $attributes */
    public function update(Violation $violation, array $attributes): Violation;

    /** @param list<string> $studentIds */
    public function hasCoachRelation(User $user, array $studentIds): bool;
}
