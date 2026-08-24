<?php

namespace App\Repositories\Eloquent;

use App\Enums\UserRole;
use App\Models\Student;
use App\Models\User;
use App\Models\Violation;
use App\Repositories\Contracts\ScheduleRepositoryInterface;
use App\Repositories\Contracts\ViolationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class EloquentViolationRepository implements ViolationRepositoryInterface
{
    public function __construct(
        private ScheduleRepositoryInterface $schedules,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Violation>
     */
    public function paginateForUser(User $user, array $filters, int $perPage, string $sort): LengthAwarePaginator
    {
        [$column, $direction] = $this->parseSort($sort);

        return $this->accessibleQuery($user)
            ->with($this->relations())
            ->when(isset($filters['student_id']), fn (Builder $query): Builder => $query->where(function (Builder $studentQuery) use ($filters): void {
                $studentQuery
                    ->where('student_id', $filters['student_id'])
                    ->orWhere('victim_student_id', $filters['student_id']);
            }))
            ->when(isset($filters['category']), fn (Builder $query): Builder => $query->where('category', $filters['category']))
            ->when(isset($filters['severity']), fn (Builder $query): Builder => $query->where('severity', $filters['severity']))
            ->when(isset($filters['status']), fn (Builder $query): Builder => $query->where('status', $filters['status']))
            ->when(isset($filters['date_from']), fn (Builder $query): Builder => $query->whereDate('incident_date', '>=', $filters['date_from']))
            ->when(isset($filters['date_to']), fn (Builder $query): Builder => $query->whereDate('incident_date', '<=', $filters['date_to']))
            ->orderBy($column, $direction)
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findAccessibleById(User $user, string $id): ?Violation
    {
        $violation = $this->accessibleQuery($user)
            ->with($this->relations())
            ->whereKey($id)
            ->first();

        return $violation instanceof Violation ? $violation : null;
    }

    /** @param array<string, mixed> $attributes */
    public function create(array $attributes): Violation
    {
        return Violation::query()->create($attributes)->load($this->relations());
    }

    /** @param array<string, mixed> $attributes */
    public function update(Violation $violation, array $attributes): Violation
    {
        $violation->update($attributes);

        return $violation->refresh()->load($this->relations());
    }

    /** @param list<string> $studentIds */
    public function hasCoachRelation(User $user, array $studentIds): bool
    {
        $coachId = $this->schedules->findCoachForUser($user)?->getKey();

        if ($coachId === null || $studentIds === []) {
            return false;
        }

        return Student::query()
            ->whereIn('id', $studentIds)
            ->whereHas('batch', fn (Builder $query): Builder => $query->where('coach_id', $coachId))
            ->exists();
    }

    /** @return Builder<Violation> */
    private function accessibleQuery(User $user): Builder
    {
        $query = Violation::query()
            ->where('tenant_id', $user->tenant_id)
            ->where('visibility', 'private');

        if ($user->role === UserRole::Admin) {
            return $query;
        }

        if ($user->role === UserRole::OrangTua) {
            return $query->where(function (Builder $parentQuery) use ($user): void {
                $parentQuery
                    ->whereHas('student.parents', fn (Builder $query): Builder => $query->whereKey($user->getKey()))
                    ->orWhereHas('victimStudent.parents', fn (Builder $query): Builder => $query->whereKey($user->getKey()));
            });
        }

        $coachId = $this->schedules->findCoachForUser($user)?->getKey();

        if ($coachId === null) {
            return $query->where('reported_by', $user->getKey());
        }

        return $query->where(function (Builder $coachQuery) use ($user, $coachId): void {
            $coachQuery
                ->where('reported_by', $user->getKey())
                ->orWhereHas('student.batch', fn (Builder $query): Builder => $query->where('coach_id', $coachId))
                ->orWhereHas('victimStudent.batch', fn (Builder $query): Builder => $query->where('coach_id', $coachId));
        });
    }

    /** @return list<string> */
    private function relations(): array
    {
        return [
            'student:id,tenant_id,batch_id,name',
            'student.parents:id,name,role',
            'victimStudent:id,tenant_id,batch_id,name',
            'victimStudent.parents:id,name,role',
            'reporter:id,name',
        ];
    }

    /** @return array{0: string, 1: 'asc'|'desc'} */
    private function parseSort(string $sort): array
    {
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        if (! in_array($column, ['incident_date', 'severity', 'status', 'created_at'], true)) {
            $column = 'incident_date';
            $direction = 'desc';
        }

        return [$column, $direction];
    }
}
