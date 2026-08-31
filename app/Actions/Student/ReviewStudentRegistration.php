<?php

namespace App\Actions\Student;

use App\Exceptions\ApiException;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

final class ReviewStudentRegistration
{
    public function __invoke(Student $student, User $admin, string $decision): Student
    {
        if ($admin->tenant_id === null || (string) $student->tenant_id !== (string) $admin->tenant_id) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Student tidak ditemukan', 404);
        }

        if (! in_array($decision, ['review', 'accept', 'reject'], true)) {
            throw new ApiException('REGISTRATION_INVALID_DECISION', 'Keputusan pendaftaran tidak valid', 422);
        }

        $permission = match ($decision) {
            'review' => 'student.registration.review',
            'accept' => 'student.registration.accept',
            'reject' => 'student.registration.reject',
        };

        if (! $admin->hasRole('admin') && ! $admin->hasPermission($permission)) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin mereview pendaftaran siswa', 403);
        }

        return DB::transaction(function () use ($student, $admin, $decision): Student {
            $record = Student::query()
                ->where('tenant_id', $admin->tenant_id)
                ->whereKey($student->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($decision === 'review') {
                if ($record->registration_status !== 'submitted') {
                    throw new ApiException('REGISTRATION_INVALID_STATE', 'Status pendaftaran tidak dapat direview', 422);
                }

                $record->update([
                    'registration_status' => 'under_review',
                    'registration_reviewed_at' => now(),
                    'registration_reviewed_by' => $admin->id,
                ]);

                return $record->refresh();
            }

            if ($record->registration_status === 'rejected' && $decision === 'reject') {
                return $record;
            }

            if ($record->registration_status === 'accepted' && $decision === 'accept' && $record->user_id !== null) {
                return $record;
            }

            if (! in_array($record->registration_status, ['submitted', 'under_review', 'accepted'], true)) {
                throw new ApiException('REGISTRATION_INVALID_STATE', 'Status pendaftaran tidak dapat direview', 422);
            }

            $record->update([
                'registration_status' => $decision === 'accept' ? 'accepted' : 'rejected',
                'player_status' => $decision === 'accept' ? 'active' : 'pending',
                'registration_reviewed_at' => now(),
                'registration_reviewed_by' => $admin->id,
            ]);

            if ($decision === 'accept' && $record->user_id === null) {
                $account = User::query()->create([
                    'tenant_id' => $admin->tenant_id,
                    'name' => $record->name,
                    'username' => 'student-' . Str::lower(Str::random(10)),
                    'email' => 'student.' . Str::lower(Str::random(12)) . '@student.local',
                    'password' => Hash::make(Str::random(32)),
                    'is_active' => true,
                ]);

                $role = Role::query()
                    ->where('tenant_id', $admin->tenant_id)
                    ->where('code', 'siswa')
                    ->firstOrFail();

                $account->roles()->syncWithoutDetaching([$role->id]);
                $record->update(['user_id' => $account->id]);
            }

            return $record->refresh();
        });
    }
}
