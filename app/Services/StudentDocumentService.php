<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\User;
use App\Support\DocumentStorage;
use Illuminate\Http\UploadedFile;

final class StudentDocumentService
{
    /** @param array<string, mixed> $attributes */
    public function createForAdmin(User $user, Student $student, array $attributes): StudentDocument
    {
        $this->ensureAccess($user, $student);
        $attributes = $this->normalizeFile($attributes);

        return $student->documents()->create([
            ...$attributes,
            'tenant_id' => $user->tenant_id,
        ]);
    }

    /** @param array<string, mixed> $attributes */
    public function updateForAdmin(User $user, StudentDocument $document, array $attributes): StudentDocument
    {
        $this->ensureAccess($user, $document->student);
        $attributes = $this->normalizeFile($attributes);
        $previousPath = $document->file_path;

        $document->update($attributes);

        if (isset($attributes['file_path']) && $attributes['file_path'] !== $previousPath) {
            DocumentStorage::delete($previousPath);
        }

        return $document->refresh();
    }

    public function deleteForAdmin(User $user, StudentDocument $document): void
    {
        $this->ensureAccess($user, $document->student);
        $path = $document->file_path;
        $document->delete();
        DocumentStorage::delete($path);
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

    /** @param array<string, mixed> $attributes @return array<string, mixed> */
    private function normalizeFile(array $attributes): array
    {
        if (($attributes['file_path'] ?? null) instanceof UploadedFile) {
            $attributes['file_path'] = DocumentStorage::store($attributes['file_path'], 'students/documents');
        } elseif (is_string($attributes['file_path'] ?? null) && filled($attributes['file_path'])) {
            DocumentStorage::assertManagedPath($attributes['file_path'], 'students/documents');
        }

        return $attributes;
    }
}
