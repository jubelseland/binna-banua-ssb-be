<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\ApiException;
use App\Models\Student;
use App\Models\User;
use App\Repositories\Contracts\StudentRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class StudentService
{
    public function __construct(
        private StudentRepositoryInterface $students,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Student>
     */
    public function paginate(User $user, array $filters): LengthAwarePaginator
    {
        $this->ensureTenant($user);
        $this->ensureRole($user, UserRole::Admin, UserRole::Pelatih);

        return $this->students->paginateForTenant(
            $user,
            $filters,
            (int) ($filters['per_page'] ?? 15),
            (string) ($filters['sort'] ?? '-created_at'),
        );
    }

    public function getById(User $user, string $id): Student
    {
        $this->ensureTenant($user);
        $this->ensureRole($user, UserRole::Admin, UserRole::Pelatih, UserRole::OrangTua, UserRole::Siswa);

        $student = $this->students->findAccessibleById($user, $id);

        if ($student === null) {
            throw $this->notFound();
        }

        return $student;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(User $user, array $attributes): Student
    {
        $this->ensureTenant($user);
        $this->ensureRole($user, UserRole::Admin);

        $attributes['tenant_id'] = $user->tenant_id;

        return $this->students->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(User $user, string $id, array $attributes): Student
    {
        $this->ensureTenant($user);
        $this->ensureRole($user, UserRole::Admin);

        $student = $this->students->findByTenant($user, $id);

        if ($student === null) {
            throw $this->notFound();
        }

        return $this->students->update($student, $attributes);
    }

    public function delete(User $user, string $id): void
    {
        $this->ensureTenant($user);
        $this->ensureRole($user, UserRole::Admin);

        $student = $this->students->findByTenant($user, $id);

        if ($student === null) {
            throw $this->notFound();
        }

        $this->students->delete($student);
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
                message: 'Anda tidak memiliki akses ke modul siswa',
                status: 403,
            );
        }
    }

    private function notFound(): ApiException
    {
        return new ApiException(
            errorCode: 'RESOURCE_NOT_FOUND',
            message: 'Data siswa tidak ditemukan',
            status: 404,
        );
    }
}
