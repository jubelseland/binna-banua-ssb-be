<?php

namespace App\Repositories\Eloquent;

use App\Enums\UserRole;
use App\Models\Student;
use App\Models\User;
use App\Repositories\Contracts\StudentRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class EloquentStudentRepository implements StudentRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Student>
     */
    public function paginateForTenant(User $user, array $filters, int $perPage, string $sort): LengthAwarePaginator
    {
        $query = Student::query()
            ->where('tenant_id', $user->tenant_id);

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['batch_id'])) {
            $query->where('batch_id', $filters['batch_id']);
        }

        [$column, $direction] = $this->parseSort($sort);

        return $query
            ->orderBy($column, $direction)
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findAccessibleById(User $user, string $id): ?Student
    {
        $query = Student::query()
            ->where('tenant_id', $user->tenant_id)
            ->whereKey($id);

        if ($user->role === UserRole::Siswa) {
            $query->where('user_id', $user->getKey());
        }

        if ($user->role === UserRole::OrangTua) {
            $query->whereHas('parents', function (Builder $parentQuery) use ($user): void {
                $parentQuery->whereKey($user->getKey());
            });
        }

        return $query->first();
    }

    public function findByTenant(User $user, string $id): ?Student
    {
        return Student::query()
            ->where('tenant_id', $user->tenant_id)
            ->whereKey($id)
            ->first();
    }

    public function findForUser(User $user): ?Student
    {
        return Student::query()
            ->where('tenant_id', $user->tenant_id)
            ->where('user_id', $user->getKey())
            ->with('guardians')
            ->first();
    }

    /**
     * @param  list<string>  $studentIds
     * @return Collection<int, Student>
     */
    public function findForBatch(User $user, string $batchId, array $studentIds): Collection
    {
        return Student::query()
            ->where('tenant_id', $user->tenant_id)
            ->where('batch_id', $batchId)
            ->whereIn('id', $studentIds)
            ->get();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Student
    {
        return Student::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Student $student, array $attributes): Student
    {
        $student->update($attributes);

        return $student->refresh();
    }

    public function delete(Student $student): void
    {
        $student->delete();
    }

    /**
     * @return array{0: string, 1: 'asc'|'desc'}
     */
    private function parseSort(string $sort): array
    {
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        if (! in_array($column, ['created_at', 'name', 'birthdate', 'join_date', 'status'], true)) {
            $column = 'created_at';
            $direction = 'desc';
        }

        return [$column, $direction];
    }
}
