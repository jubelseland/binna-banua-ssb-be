<?php

namespace App\Repositories\Eloquent;

use App\Enums\UserRole;
use App\Models\SkillAssessment;
use App\Models\Student;
use App\Models\User;
use App\Repositories\Contracts\ScheduleRepositoryInterface;
use App\Repositories\Contracts\SkillAssessmentRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class EloquentSkillAssessmentRepository implements SkillAssessmentRepositoryInterface
{
    public function __construct(
        private ScheduleRepositoryInterface $schedules,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, SkillAssessment>
     */
    public function paginateForUser(User $user, array $filters, int $perPage, string $sort): LengthAwarePaginator
    {
        [$column, $direction] = $this->parseSort($sort);

        return $this->accessibleQuery($user)
            ->with($this->relations())
            ->when(isset($filters['student_id']), fn (Builder $query): Builder => $query->where('student_id', $filters['student_id']))
            ->when(isset($filters['coach_id']), fn (Builder $query): Builder => $query->where('coach_id', $filters['coach_id']))
            ->when(isset($filters['category']), fn (Builder $query): Builder => $query->where('category', $filters['category']))
            ->when(isset($filters['date_from']), fn (Builder $query): Builder => $query->whereDate('assessment_date', '>=', $filters['date_from']))
            ->when(isset($filters['date_to']), fn (Builder $query): Builder => $query->whereDate('assessment_date', '<=', $filters['date_to']))
            ->orderBy($column, $direction)
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, SkillAssessment>
     */
    public function paginateForStudent(User $user, Student $student, array $filters, int $perPage, string $sort): LengthAwarePaginator
    {
        [$column, $direction] = $this->parseSort($sort);

        return SkillAssessment::query()
            ->where('tenant_id', $user->tenant_id)
            ->where('student_id', $student->getKey())
            ->with($this->relations())
            ->when(isset($filters['category']), fn (Builder $query): Builder => $query->where('category', $filters['category']))
            ->when(isset($filters['coach_id']), fn (Builder $query): Builder => $query->where('coach_id', $filters['coach_id']))
            ->when(isset($filters['date_from']), fn (Builder $query): Builder => $query->whereDate('assessment_date', '>=', $filters['date_from']))
            ->when(isset($filters['date_to']), fn (Builder $query): Builder => $query->whereDate('assessment_date', '<=', $filters['date_to']))
            ->orderBy($column, $direction)
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findAccessibleById(User $user, string $id): ?SkillAssessment
    {
        $assessment = $this->accessibleQuery($user)
            ->with($this->relations())
            ->whereKey($id)
            ->first();

        return $assessment instanceof SkillAssessment ? $assessment : null;
    }

    /** @param array<string, mixed> $attributes */
    public function create(array $attributes): SkillAssessment
    {
        return SkillAssessment::query()->create($attributes)->load($this->relations());
    }

    /** @param array<string, mixed> $attributes */
    public function update(SkillAssessment $assessment, array $attributes): SkillAssessment
    {
        $assessment->update($attributes);

        return $assessment->refresh()->load($this->relations());
    }

    /** @return Builder<SkillAssessment> */
    private function accessibleQuery(User $user): Builder
    {
        $query = SkillAssessment::query()->where('tenant_id', $user->tenant_id);

        if ($user->role !== UserRole::Pelatih) {
            return $query;
        }

        $coachId = $this->schedules->findCoachForUser($user)?->getKey();

        return $coachId === null
            ? $query->whereKey('00000000-0000-0000-0000-000000000000')
            : $query->where('coach_id', $coachId);
    }

    /** @return list<string> */
    private function relations(): array
    {
        return [
            'student:id,tenant_id,batch_id,name',
            'coach:id,tenant_id,name',
        ];
    }

    /** @return array{0: string, 1: 'asc'|'desc'} */
    private function parseSort(string $sort): array
    {
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        if (! in_array($column, ['assessment_date', 'score', 'created_at'], true)) {
            $column = 'assessment_date';
            $direction = 'desc';
        }

        return [$column, $direction];
    }
}
