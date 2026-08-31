<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\User;

final class StudentDocumentService
{
    /** @param array<string, mixed> $attributes */
    public function createForAdmin(User $user, Student $student, array $attributes): StudentDocument
    {
        $this->ensureAccess($user, $student);

        return $student->documents()->create([
            ...$attributes,
            'tenant_id' => $user->tenant_id,
        ]);
    }

    /** @param array<string, mixed> $attributes */
    public function updateForAdmin(User $user, StudentDocument $document, array $attributes): StudentDocument
    {
        $this->ensureAccess($user, $document->student);

        $document->update($attributes);

        return $document->refresh();
    }

    public function deleteForAdmin(User $user, StudentDocument $document): void
    {
        $this->ensureAccess($user, $document->student);
        $document->delete();
    }

    private function ensureAccess(User $user, ?Student $student): void
    {
        if ($student === null
            || $user->tenant_id === null
            || (string) $student->tenant_id !== (string) $user->tenant_id
            || (! $user->hasRole('admin') && ! $user->hasPermission('student.document.manage'))) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin mengelola dokumen siswa', 403);
        }
    }
}
