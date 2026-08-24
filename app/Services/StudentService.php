<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\ApiException;
use App\Models\Student;
use App\Models\User;
use App\Repositories\Contracts\StudentRepositoryInterface;
use App\Support\StudentPhotoStorage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Throwable;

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

        $newPhotoPath = $this->storePhoto($attributes);

        try {
            return $this->students->create($attributes);
        } catch (Throwable $exception) {
            StudentPhotoStorage::delete($newPhotoPath);

            throw $exception;
        }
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

        $oldPhotoPath = $student->photo_url;
        $newPhotoPath = $this->storePhoto($attributes);

        try {
            $updatedStudent = $this->students->update($student, $attributes);
        } catch (Throwable $exception) {
            StudentPhotoStorage::delete($newPhotoPath);

            throw $exception;
        }

        if ($newPhotoPath !== null && $newPhotoPath !== $oldPhotoPath) {
            StudentPhotoStorage::delete($oldPhotoPath);
        }

        return $updatedStudent;
    }

    public function delete(User $user, string $id): void
    {
        $this->ensureTenant($user);
        $this->ensureRole($user, UserRole::Admin);

        $student = $this->students->findByTenant($user, $id);

        if ($student === null) {
            throw $this->notFound();
        }

        StudentPhotoStorage::delete($student->photo_url);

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

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function storePhoto(array &$attributes): ?string
    {
        $photo = $attributes['photo'] ?? null;

        if (! $photo instanceof UploadedFile) {
            unset($attributes['photo']);

            return null;
        }

        $path = StudentPhotoStorage::store($photo);
        $attributes['photo_url'] = $path;
        unset($attributes['photo']);

        return $path;
    }
}
