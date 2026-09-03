<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Injury;
use App\Models\Student;
use App\Models\TrainingSession;
use App\Models\User;

final class InjuryService
{
    /** @param array<string, mixed> $data */
    public function create(User $user, array $data): Injury
    {
        $this->ensureAccess($user, 'injury.create');
        $this->ensureStudent($user, (string) $data['student_id']);

        if (isset($data['training_session_id'])) {
            $this->ensureSession($user, (string) $data['training_session_id']);
        }

        return Injury::query()->create([
            'tenant_id' => $user->tenant_id,
            'reported_by' => $user->id,
            'status' => $data['status'] ?? 'reported',
            ...$data,
        ]);
    }

    /** @param array<string, mixed> $data */
    public function update(User $user, Injury $injury, array $data): Injury
    {
        $this->ensureAccess($user, 'injury.update');
        $this->ensureRecordTenant($user, $injury);

        if (isset($data['student_id'])) {
            $this->ensureStudent($user, (string) $data['student_id']);
        }

        if (isset($data['training_session_id'])) {
            $this->ensureSession($user, (string) $data['training_session_id']);
        }

        $injury->update($data);

        return $injury->refresh();
    }

    public function close(User $user, Injury $injury): Injury
    {
        $this->ensureAccess($user, 'injury.close');
        $this->ensureRecordTenant($user, $injury);
        $injury->update(['status' => 'closed']);

        return $injury->refresh();
    }

    private function ensureStudent(User $user, string $studentId): void
    {
        if (! Student::query()->where('tenant_id', $user->tenant_id)->whereKey($studentId)->exists()) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Siswa tidak ditemukan', 404);
        }
    }

    private function ensureSession(User $user, string $sessionId): void
    {
        if (! TrainingSession::query()->where('tenant_id', $user->tenant_id)->whereKey($sessionId)->exists()) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Session tidak ditemukan', 404);
        }
    }

    private function ensureAccess(User $user, string $permission): void
    {
        if ($user->tenant_id === null || (! $user->hasRole('admin') && ! $user->hasPermission($permission))) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin mengelola cedera', 403);
        }
    }

    private function ensureRecordTenant(User $user, Injury $injury): void
    {
        if ((string) $injury->tenant_id !== (string) $user->tenant_id) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Cedera tidak ditemukan', 404);
        }
    }
}
