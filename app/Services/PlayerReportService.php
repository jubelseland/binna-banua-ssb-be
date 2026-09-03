<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\PlayerReport;
use App\Models\Student;
use App\Models\TrainingPeriod;
use App\Models\User;
use App\Support\DocumentStorage;
use Illuminate\Http\UploadedFile;

final class PlayerReportService
{
    /** @param array<string, mixed> $data */
    public function create(User $user, array $data): PlayerReport
    {
        $this->ensureAccess($user, 'report.create');
        $this->ensureStudent($user, (string) $data['student_id']);
        $this->ensurePeriod($user, (string) $data['training_period_id']);

        $file = $data['file'] ?? $data['file_path'] ?? null;
        if (! $file instanceof UploadedFile && ! is_string($file)) {
            throw new ApiException('REPORT_FILE_REQUIRED', 'File raport wajib diunggah', 422);
        }

        return PlayerReport::query()->create([
            'tenant_id' => $user->tenant_id,
            'student_id' => $data['student_id'],
            'training_period_id' => $data['training_period_id'],
            'average_score' => $data['average_score'],
            'uploaded_by' => $user->id,
            ...$this->fileAttributes($file, $data),
        ]);
    }

    /** @param array<string, mixed> $data */
    public function update(User $user, PlayerReport $report, array $data): PlayerReport
    {
        $this->ensureAccess($user, 'report.update');

        if ((string) $report->tenant_id !== (string) $user->tenant_id) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Raport tidak ditemukan', 404);
        }

        $report->fill(array_intersect_key($data, array_flip(['average_score'])));
        $file = $data['file'] ?? $data['file_path'] ?? null;
        $previousPath = $report->file_path;
        if ($file instanceof UploadedFile || is_string($file)) {
            $report->fill($this->fileAttributes($file, $data));
        }
        $report->save();

        if ($report->file_path !== $previousPath) {
            DocumentStorage::delete($previousPath);
        }

        return $report->refresh();
    }

    /** @param UploadedFile|string $file @param array<string, mixed> $data @return array<string, mixed> */
    private function fileAttributes(UploadedFile | string $file, array $data): array
    {
        if ($file instanceof UploadedFile) {
            return [
                'file_path' => DocumentStorage::store($file, 'students/reports'),
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize(),
            ];
        }

        $attributes = ['file_path' => $file];

        DocumentStorage::assertManagedPath($file, 'students/reports');

        foreach (['original_name', 'mime_type', 'file_size'] as $attribute) {
            if (array_key_exists($attribute, $data)) {
                $attributes[$attribute] = $data[$attribute];
            }
        }

        return $attributes;
    }

    private function ensureStudent(User $user, string $id): void
    {
        if (! Student::query()->where('tenant_id', $user->tenant_id)->whereKey($id)->exists()) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Siswa tidak ditemukan', 404);
        }
    }

    private function ensurePeriod(User $user, string $id): void
    {
        if (! TrainingPeriod::query()->where('tenant_id', $user->tenant_id)->whereKey($id)->exists()) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Periode latihan tidak ditemukan', 404);
        }
    }

    private function ensureAccess(User $user, string $permission): void
    {
        if ($user->tenant_id === null || (! $user->hasRole('admin') && ! $user->hasPermission($permission))) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin mengelola raport', 403);
        }
    }
}
