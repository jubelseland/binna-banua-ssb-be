<?php

namespace App\Repositories\Contracts;

use App\Models\Student;
use App\Models\Tournament;
use App\Models\TournamentResult;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface TournamentResultRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, TournamentResult>
     */
    public function paginateForTournament(User $user, Tournament $tournament, array $filters, int $perPage, string $sort): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, TournamentResult>
     */
    public function paginateForStudent(User $user, Student $student, array $filters, int $perPage, string $sort): LengthAwarePaginator;

    /** @param array<string, mixed> $attributes */
    public function create(Tournament $tournament, array $attributes): TournamentResult;
}
