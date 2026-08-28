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
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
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

        if (! $user->hasAnyRole(UserRole::Admin->value, UserRole::Pelatih->value)
            && ! $user->hasPermission('staff.student.view')) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin melihat data siswa', 403);
        }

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

    public function profile(User $user): Student
    {
        $this->ensureTenant($user);

        if (! $user->hasRole(UserRole::Siswa->value)) {
            throw new ApiException('FORBIDDEN_ROLE', 'Endpoint ini hanya untuk akun siswa', 403);
        }

        $student = $this->students->findForUser($user);

        if ($student === null) {
            throw $this->notFound();
        }

        return $student;
    }

    /** @param array<string, mixed> $attributes */
    public function updateProfile(User $user, array $attributes): Student
    {
        $student = $this->profile($user);

        return $this->students->update($student, $attributes);
    }

    public function updatePassword(User $user, string $password): void
    {
        $this->profile($user);
        $user->forceFill(['password' => Hash::make($password)])->save();
    }

    /** @param array<string, mixed> $attributes */
    public function createDomain(User $user, array $attributes): Student
    {
        $this->ensureCanManage($user);
        Gate::forUser($user)->authorize('create', Student::class);

        return $this->students->create($this->normalizeDomainAttributes($user, $attributes));
    }

    /** @param array<string, mixed> $attributes */
    public function updateDomain(User $user, string $id, array $attributes): Student
    {
        $this->ensureCanManage($user);
        $student = $this->students->findByTenant($user, $id);

        if ($student === null) {
            throw $this->notFound();
        }

        Gate::forUser($user)->authorize('update', $student);

        return $this->students->update($student, $this->normalizeDomainAttributes($user, $attributes, false));
    }

    public function findDomain(User $user, string $id): Student
    {
        $this->ensureCanManage($user);
        $student = $this->students->findByTenant($user, $id);

        if ($student === null) {
            throw $this->notFound();
        }

        Gate::forUser($user)->authorize('view', $student);

        return $student->load('guardians');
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
        $this->ensureCanManage($user);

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
        $this->ensureCanManage($user);

        $student = $this->students->findByTenant($user, $id);

        if ($student === null) {
            throw $this->notFound();
        }

        Gate::forUser($user)->authorize('delete', $student);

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

    private function ensureCanManage(User $user): void
    {
        $this->ensureTenant($user);

        if ($user->role === UserRole::Admin || $user->hasPermission('staff.student.manage')) {
            return;
        }

        throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin mengelola siswa', 403);
    }

    /** @param array<string, mixed> $attributes */
    private function normalizeDomainAttributes(User $user, array $attributes, bool $creating = true): array
    {
        $attributes['tenant_id'] = $user->tenant_id;

        if (isset($attributes['birth_year']) && ! isset($attributes['birthdate'])) {
            $attributes['birthdate'] = sprintf('%d-01-01', $attributes['birth_year']);
        }

        if ($creating) {
            $attributes['join_date'] ??= now()->toDateString();
        }

        return $attributes;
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
