<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\ApiException;
use App\Models\ParentStudent;
use App\Models\User;
use App\Repositories\Contracts\ParentStudentRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ParentStudentService
{
    public function __construct(
        private ParentStudentRepositoryInterface $links,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, ParentStudent>
     */
    public function paginate(User $user, array $filters): LengthAwarePaginator
    {
        $this->ensureAdmin($user);

        return $this->links->paginateForTenant(
            $user,
            $filters,
            (int) ($filters['per_page'] ?? 15),
            (string) ($filters['sort'] ?? '-created_at'),
        );
    }

    /** @param array<string, mixed> $attributes */
    public function create(User $user, array $attributes): ParentStudent
    {
        $this->ensureAdmin($user);
        $this->validateReferences($user, $attributes);

        if ($this->links->pairExists($user, (string) $attributes['user_id'], (string) $attributes['student_id'])) {
            throw new ApiException('DUPLICATE_ENTRY', 'Relasi orang tua dan siswa sudah tersedia', 422);
        }

        $attributes['is_primary_contact'] = (bool) ($attributes['is_primary_contact'] ?? true);

        return DB::transaction(function () use ($user, $attributes): ParentStudent {
            $link = $this->links->create($attributes);

            $this->synchronizePrimary($user, $link);

            return $this->links->findByTenant($user, (string) $link->getKey()) ?? $link;
        });
    }

    /** @param array<string, mixed> $attributes */
    public function update(User $user, string $id, array $attributes): ParentStudent
    {
        $this->ensureAdmin($user);
        $link = $this->findOrFail($user, $id);

        $parentId = (string) ($attributes['user_id'] ?? $link->user_id);
        $studentId = (string) ($attributes['student_id'] ?? $link->student_id);
        $this->validateReferences($user, [
            'user_id' => $parentId,
            'student_id' => $studentId,
        ]);

        if ($this->links->pairExists($user, $parentId, $studentId, $id)) {
            throw new ApiException('DUPLICATE_ENTRY', 'Relasi orang tua dan siswa sudah tersedia', 422);
        }

        return DB::transaction(function () use ($user, $link, $attributes): ParentStudent {
            $updatedLink = $this->links->update($link, $attributes);

            $this->synchronizePrimary($user, $updatedLink);

            return $this->links->findByTenant($user, (string) $updatedLink->getKey()) ?? $updatedLink;
        });
    }

    public function delete(User $user, string $id): void
    {
        $this->ensureAdmin($user);
        $link = $this->findOrFail($user, $id);
        $wasPrimary = (bool) $link->is_primary_contact;

        DB::transaction(function () use ($user, $link, $wasPrimary): void {
            $this->links->delete($link);

            if ($wasPrimary) {
                $replacement = $this->links->findFirstForStudent($user, (string) $link->student_id);

                if ($replacement !== null) {
                    $this->links->update($replacement, ['is_primary_contact' => true]);
                }
            }
        });
    }

    /**
     * @return array{link: ParentStudent, login: string, temporary_password: string}
     */
    public function sendCredentials(User $user, string $id): array
    {
        $this->ensureAdmin($user);
        $link = $this->findOrFail($user, $id);
        $primaryLink = $this->links->findPrimaryForStudent($user, (string) $link->student_id) ?? $link;
        $studentUser = $primaryLink->student?->user;

        if ($studentUser === null) {
            throw new ApiException(
                'VALIDATION_ERROR',
                'Siswa belum memiliki akun login untuk dikirimkan kredensialnya',
                422,
            );
        }

        $temporaryPassword = Str::password(12);
        $studentUser->forceFill(['password' => Hash::make($temporaryPassword)])->save();
        $studentUser->tokens()->delete();

        return [
            'link' => $primaryLink,
            'login' => $studentUser->email,
            'temporary_password' => $temporaryPassword,
        ];
    }

    private function synchronizePrimary(User $user, ParentStudent $link): void
    {
        if ($link->is_primary_contact) {
            $this->links->clearPrimaryForStudent($user, (string) $link->student_id, (string) $link->getKey());

            return;
        }

        if ($this->links->findPrimaryForStudent($user, (string) $link->student_id) !== null) {
            return;
        }

        $replacement = $this->links->findFirstForStudent($user, (string) $link->student_id, (string) $link->getKey());

        if ($replacement !== null) {
            $this->links->update($replacement, ['is_primary_contact' => true]);
        } else {
            $this->links->update($link, ['is_primary_contact' => true]);
        }
    }

    /** @param array<string, mixed> $attributes */
    private function validateReferences(User $user, array $attributes): void
    {
        $parentId = (string) ($attributes['user_id'] ?? '');
        $studentId = (string) ($attributes['student_id'] ?? '');

        if (! $this->links->parentExistsForTenant($user, $parentId)) {
            throw new ApiException('VALIDATION_ERROR', 'Akun orang tua tidak ditemukan', 422);
        }

        if (! $this->links->studentExistsForTenant($user, $studentId)) {
            throw new ApiException('VALIDATION_ERROR', 'Siswa tidak ditemukan', 422);
        }
    }

    private function findOrFail(User $user, string $id): ParentStudent
    {
        $link = $this->links->findByTenant($user, $id);

        if ($link === null) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Relasi orang tua dan siswa tidak ditemukan', 404);
        }

        return $link;
    }

    private function ensureAdmin(User $user): void
    {
        if ($user->tenant_id === null || $user->role !== UserRole::Admin) {
            throw new ApiException('FORBIDDEN_ROLE', 'Hanya admin yang dapat mengelola relasi orang tua dan siswa', 403);
        }
    }
}
