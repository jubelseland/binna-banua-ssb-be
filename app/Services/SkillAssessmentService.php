<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\ApiException;
use App\Models\SkillAssessment;
use App\Models\User;
use App\Repositories\Contracts\ScheduleRepositoryInterface;
use App\Repositories\Contracts\SkillAssessmentRepositoryInterface;
use App\Repositories\Contracts\StudentRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class SkillAssessmentService
{
    public function __construct(
        private SkillAssessmentRepositoryInterface $assessments,
        private ScheduleRepositoryInterface $schedules,
        private StudentRepositoryInterface $students,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, SkillAssessment>
     */
    public function paginate(User $user, array $filters): LengthAwarePaginator
    {
        $this->ensureTenant($user);
        $this->ensureRole($user, UserRole::Admin, UserRole::Pelatih);

        return $this->assessments->paginateForUser(
            $user,
            $filters,
            (int) ($filters['per_page'] ?? 15),
            (string) ($filters['sort'] ?? '-assessment_date'),
        );
    }

    /** @param array<string, mixed> $attributes */
    public function create(User $user, array $attributes): SkillAssessment
    {
        $this->ensureTenant($user);
        $this->ensureRole($user, UserRole::Admin, UserRole::Pelatih);

        $attributes['tenant_id'] = $user->tenant_id;

        if ($user->role === UserRole::Pelatih) {
            $attributes['coach_id'] = $this->coachIdFor($user);
        }

        return $this->assessments->create($attributes);
    }

    /** @param array<string, mixed> $attributes */
    public function update(User $user, string $id, array $attributes): SkillAssessment
    {
        $this->ensureTenant($user);
        $this->ensureRole($user, UserRole::Pelatih);

        $assessment = $this->assessments->findAccessibleById($user, $id);

        if ($assessment === null) {
            throw $this->notFound();
        }

        return $this->assessments->update($assessment, $attributes);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, SkillAssessment>
     */
    public function paginateForStudent(User $user, string $studentId, array $filters): LengthAwarePaginator
    {
        $this->ensureTenant($user);
        $this->ensureRole($user, UserRole::Admin, UserRole::Pelatih, UserRole::OrangTua, UserRole::Siswa);

        $student = $this->students->findAccessibleById($user, $studentId);

        if ($student === null) {
            throw new ApiException(
                errorCode: 'RESOURCE_NOT_FOUND',
                message: 'Data siswa tidak ditemukan',
                status: 404,
            );
        }

        return $this->assessments->paginateForStudent(
            $user,
            $student,
            $filters,
            (int) ($filters['per_page'] ?? 15),
            (string) ($filters['sort'] ?? '-assessment_date'),
        );
    }

    private function coachIdFor(User $user): string
    {
        $coachId = $this->schedules->findCoachForUser($user)?->getKey();

        if ($coachId === null) {
            throw new ApiException(
                errorCode: 'FORBIDDEN_ROLE',
                message: 'Akun pelatih belum memiliki data pelatih',
                status: 403,
            );
        }

        return (string) $coachId;
    }

    private function ensureTenant(User $user): void
    {
        if ($user->tenant_id === null) {
            throw new ApiException(
                errorCode: 'FORBIDDEN_ROLE',
                message: 'Akun belum terhubung ke SSB',
                status: 403,
            );
        }
    }

    private function ensureRole(User $user, UserRole ...$roles): void
    {
        if (! in_array($user->role, $roles, true)) {
            throw new ApiException(
                errorCode: 'FORBIDDEN_ROLE',
                message: 'Anda tidak memiliki akses ke modul penilaian skill',
                status: 403,
            );
        }
    }

    private function notFound(): ApiException
    {
        return new ApiException(
            errorCode: 'RESOURCE_NOT_FOUND',
            message: 'Penilaian skill tidak ditemukan',
            status: 404,
        );
    }
}
