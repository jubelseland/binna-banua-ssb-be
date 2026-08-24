<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\ApiException;
use App\Models\Student;
use App\Models\User;
use App\Models\Violation;
use App\Notifications\ViolationRecordedNotification;
use App\Repositories\Contracts\ViolationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class ViolationService
{
    public function __construct(
        private ViolationRepositoryInterface $violations,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Violation>
     */
    public function paginate(User $user, array $filters): LengthAwarePaginator
    {
        $this->ensureTenant($user);
        $this->ensureRole($user, UserRole::Admin, UserRole::Pelatih, UserRole::OrangTua);

        return $this->violations->paginateForUser(
            $user,
            $filters,
            (int) ($filters['per_page'] ?? 15),
            (string) ($filters['sort'] ?? '-incident_date'),
        );
    }

    /** @param array<string, mixed> $attributes */
    public function create(User $user, array $attributes): Violation
    {
        $this->ensureTenant($user);
        $this->ensureRole($user, UserRole::Admin, UserRole::Pelatih);

        $attributes = $this->normalizeAttributes($attributes);
        $this->validateParticipants($attributes);

        if ($user->role === UserRole::Pelatih && ! $this->violations->hasCoachRelation($user, $this->participantIds($attributes))) {
            throw new ApiException(
                errorCode: 'FORBIDDEN_ROLE',
                message: 'Pelatih hanya dapat mencatat pelanggaran siswa yang terkait kelompoknya',
                status: 403,
            );
        }

        return DB::transaction(function () use ($user, $attributes): Violation {
            $violation = $this->violations->create([
                ...$attributes,
                'tenant_id' => $user->tenant_id,
                'reported_by' => $user->getKey(),
                'status' => 'dalam_proses',
                'visibility' => 'private',
            ]);

            $this->notifyParents($violation);

            return $violation;
        });
    }

    /** @param array<string, mixed> $attributes */
    public function update(User $user, string $id, array $attributes): Violation
    {
        $this->ensureTenant($user);
        $this->ensureRole($user, UserRole::Admin);

        $violation = $this->violations->findAccessibleById($user, $id);

        if ($violation === null) {
            throw $this->notFound();
        }

        return $this->violations->update($violation, $attributes);
    }

    /** @param array<string, mixed> $attributes */
    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function normalizeAttributes(array $attributes): array
    {
        $attributes['category'] = mb_strtolower(trim((string) ($attributes['category'] ?? '')));

        return $attributes;
    }

    /** @param array<string, mixed> $attributes */
    private function validateParticipants(array $attributes): void
    {
        $studentId = $attributes['student_id'] ?? null;
        $victimStudentId = $attributes['victim_student_id'] ?? null;
        $category = $attributes['category'] ?? null;

        if ($studentId === null && $victimStudentId === null) {
            throw new ApiException('VALIDATION_ERROR', 'Siswa pelaku atau korban wajib diisi', 422);
        }

        if ($studentId !== null && $studentId === $victimStudentId) {
            throw new ApiException('VALIDATION_ERROR', 'Siswa pelaku dan korban harus berbeda', 422);
        }

        if ($category === 'bullying' && ($studentId === null || $victimStudentId === null)) {
            throw new ApiException('VALIDATION_ERROR', 'Kasus bullying wajib mencatat pelaku dan korban', 422);
        }

        if ($category !== 'bullying' && $victimStudentId !== null) {
            throw new ApiException('VALIDATION_ERROR', 'Korban hanya dapat diisi untuk kategori bullying', 422);
        }
    }

    /** @param array<string, mixed> $attributes */
    /**
     * @param  array<string, mixed>  $attributes
     * @return list<string>
     */
    private function participantIds(array $attributes): array
    {
        $ids = [
            $attributes['student_id'] ?? null,
            $attributes['victim_student_id'] ?? null,
        ];
        $participantIds = [];

        foreach ($ids as $id) {
            if (is_string($id)) {
                $participantIds[] = $id;
            }
        }

        return $participantIds;
    }

    private function notifyParents(Violation $violation): void
    {
        $students = collect([$violation->student, $violation->victimStudent])
            ->filter(fn (?Student $student): bool => $student instanceof Student);
        $parents = $students
            ->flatMap(fn (Student $student) => $student->parents)
            ->filter(fn (User $parent): bool => $parent->role === UserRole::OrangTua)
            ->unique(fn (User $parent): string => (string) $parent->getKey());

        if ($parents->isNotEmpty()) {
            Notification::send($parents, new ViolationRecordedNotification($violation));
        }
    }

    private function ensureTenant(User $user): void
    {
        if ($user->tenant_id === null) {
            throw new ApiException('FORBIDDEN_ROLE', 'Akun belum terhubung ke SSB', 403);
        }
    }

    private function ensureRole(User $user, UserRole ...$roles): void
    {
        if (! in_array($user->role, $roles, true)) {
            throw new ApiException('FORBIDDEN_ROLE', 'Anda tidak memiliki akses ke modul pelanggaran', 403);
        }
    }

    private function notFound(): ApiException
    {
        return new ApiException('RESOURCE_NOT_FOUND', 'Pelanggaran tidak ditemukan', 404);
    }
}
