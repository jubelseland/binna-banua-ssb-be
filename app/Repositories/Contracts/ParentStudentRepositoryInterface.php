<?php

namespace App\Repositories\Contracts;

use App\Models\ParentStudent;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ParentStudentRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, ParentStudent>
     */
    public function paginateForTenant(User $user, array $filters, int $perPage, string $sort): LengthAwarePaginator;

    public function findByTenant(User $user, string $id): ?ParentStudent;

    public function parentExistsForTenant(User $user, string $parentId): bool;

    public function studentExistsForTenant(User $user, string $studentId): bool;

    public function pairExists(User $user, string $parentId, string $studentId, ?string $ignoreId = null): bool;

    /** @param array<string, mixed> $attributes */
    public function create(array $attributes): ParentStudent;

    /** @param array<string, mixed> $attributes */
    public function update(ParentStudent $link, array $attributes): ParentStudent;

    public function delete(ParentStudent $link): void;

    public function clearPrimaryForStudent(User $user, string $studentId, string $exceptId): void;

    public function findPrimaryForStudent(User $user, string $studentId): ?ParentStudent;

    public function findFirstForStudent(User $user, string $studentId, ?string $exceptId = null): ?ParentStudent;
}
