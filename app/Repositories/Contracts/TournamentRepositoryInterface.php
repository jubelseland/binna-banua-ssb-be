<?php

namespace App\Repositories\Contracts;

use App\Models\Tournament;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface TournamentRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Tournament>
     */
    public function paginateForAdmin(User $user, array $filters, int $perPage, string $sort): LengthAwarePaginator;

    public function findForAdmin(User $user, string $id): ?Tournament;

    public function findForResults(User $user, string $id): ?Tournament;

    /** @param array<string, mixed> $attributes */
    public function create(array $attributes): Tournament;
}
