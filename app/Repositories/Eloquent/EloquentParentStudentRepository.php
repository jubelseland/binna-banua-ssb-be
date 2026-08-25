<?php

namespace App\Repositories\Eloquent;

use App\Models\ParentStudent;
use App\Models\Student;
use App\Models\User;
use App\Repositories\Contracts\ParentStudentRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class EloquentParentStudentRepository implements ParentStudentRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, ParentStudent>
     */
    public function paginateForTenant(User $user, array $filters, int $perPage, string $sort): LengthAwarePaginator
    {
        $query = $this->tenantQuery($user)
            ->with($this->relations());

        if (isset($filters['student_id'])) {
            $query->where('student_id', $filters['student_id']);
        }

        if (isset($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        [$column, $direction] = $this->parseSort($sort);

        return $query->orderBy($column, $direction)->paginate($perPage)->withQueryString();
    }

    public function findByTenant(User $user, string $id): ?ParentStudent
    {
        return $this->tenantQuery($user)->with($this->relations())->whereKey($id)->first();
    }

    public function parentExistsForTenant(User $user, string $parentId): bool
    {
        return User::query()
            ->whereKey($parentId)
            ->where('tenant_id', $user->tenant_id)
            ->where('role', 'orang_tua')
            ->exists();
    }

    public function studentExistsForTenant(User $user, string $studentId): bool
    {
        return Student::query()
            ->withoutGlobalScopes()
            ->whereKey($studentId)
            ->where('tenant_id', $user->tenant_id)
            ->whereNull('deleted_at')
            ->exists();
    }

    public function pairExists(User $user, string $parentId, string $studentId, ?string $ignoreId = null): bool
    {
        $query = $this->tenantQuery($user)
            ->where('user_id', $parentId)
            ->where('student_id', $studentId);

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        return $query->exists();
    }

    /** @param array<string, mixed> $attributes */
    public function create(array $attributes): ParentStudent
    {
        return ParentStudent::query()->create($attributes);
    }

    /** @param array<string, mixed> $attributes */
    public function update(ParentStudent $link, array $attributes): ParentStudent
    {
        $link->update($attributes);

        return $link->refresh()->load($this->relations());
    }

    public function delete(ParentStudent $link): void
    {
        $link->delete();
    }

    public function clearPrimaryForStudent(User $user, string $studentId, string $exceptId): void
    {
        $this->tenantQuery($user)
            ->where('student_id', $studentId)
            ->whereKeyNot($exceptId)
            ->update(['is_primary_contact' => false]);
    }

    public function findPrimaryForStudent(User $user, string $studentId): ?ParentStudent
    {
        return $this->tenantQuery($user)
            ->with($this->relations())
            ->where('student_id', $studentId)
            ->where('is_primary_contact', true)
            ->first();
    }

    public function findFirstForStudent(User $user, string $studentId, ?string $exceptId = null): ?ParentStudent
    {
        $query = $this->tenantQuery($user)->where('student_id', $studentId)->oldest();

        if ($exceptId !== null) {
            $query->whereKeyNot($exceptId);
        }

        return $query->with($this->relations())->first();
    }

    /** @return list<string> */
    private function relations(): array
    {
        return [
            'user:id,tenant_id,name,email,phone,role',
            'student:id,tenant_id,user_id,name',
            'student.user:id,name,email',
        ];
    }

    /** @return Builder<ParentStudent> */
    private function tenantQuery(User $user): Builder
    {
        return ParentStudent::query()
            ->whereHas('student', function (Builder $query) use ($user): void {
                $query->withoutGlobalScopes()
                    ->where('students.tenant_id', $user->tenant_id)
                    ->whereNull('students.deleted_at');
            })
            ->whereHas('user', function (Builder $query) use ($user): void {
                $query->where('users.tenant_id', $user->tenant_id);
            });
    }

    /** @return array{0: string, 1: 'asc'|'desc'} */
    private function parseSort(string $sort): array
    {
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        if (! in_array($column, ['created_at', 'relation', 'is_primary_contact'], true)) {
            $column = 'created_at';
            $direction = 'desc';
        }

        return [$column, $direction];
    }
}
