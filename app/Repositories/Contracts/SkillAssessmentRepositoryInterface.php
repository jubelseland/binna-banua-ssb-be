<?php

namespace App\Repositories\Contracts;

use App\Models\SkillAssessment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface SkillAssessmentRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, SkillAssessment>
     */
    public function paginateForUser(User $user, array $filters, int $perPage, string $sort): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, SkillAssessment>
     */
    public function paginateForStudent(User $user, Student $student, array $filters, int $perPage, string $sort): LengthAwarePaginator;

    public function findAccessibleById(User $user, string $id): ?SkillAssessment;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): SkillAssessment;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(SkillAssessment $assessment, array $attributes): SkillAssessment;
}
