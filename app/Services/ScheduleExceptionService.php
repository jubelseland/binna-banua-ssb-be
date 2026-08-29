<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\CoachProfile;
use App\Models\ScheduleException;
use App\Models\Squad;
use App\Models\TrainingScheduleTemplate;
use App\Models\TrainingSession;
use App\Models\User;
use App\Repositories\Contracts\ScheduleExceptionRepositoryInterface;
use App\Repositories\Contracts\TrainingScheduleTemplateRepositoryInterface;
use App\Repositories\Contracts\TrainingSessionRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ScheduleExceptionService
{
    public function __construct(
        private ScheduleExceptionRepositoryInterface $exceptions,
        private TrainingScheduleTemplateRepositoryInterface $templates,
        private TrainingSessionRepositoryInterface $sessions,
        private ScheduleConflictService $conflicts,
        private TrainingSessionGenerator $generator,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, ScheduleException>
     */
    public function paginate(User $user, array $filters): LengthAwarePaginator
    {
        $this->ensureTenant($user);
        $this->ensureCanManage($user);

        return $this->exceptions->paginateForTenant(
            $user,
            $filters,
            (int) ($filters['per_page'] ?? 15),
            (string) ($filters['sort'] ?? '-applies_on'),
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(User $user, array $attributes): ScheduleException
    {
        $this->ensureTenant($user);
        $this->ensureCanManage($user);

        $type = $attributes['type'];
        $attributes['tenant_id'] = $user->tenant_id;
        $attributes['status'] = ScheduleException::STATUS_APPLIED;

        return DB::transaction(function () use ($user, $type, $attributes): ScheduleException {
            $session = $this->resolveSession($user, $attributes);

            return match ($type) {
                ScheduleException::TYPE_CANCEL => $this->applyCancel($attributes, $session),
                ScheduleException::TYPE_RESCHEDULE => $this->applyReschedule($attributes, $session),
                ScheduleException::TYPE_RELOCATE => $this->applyRelocate($attributes, $session),
                ScheduleException::TYPE_SUBSTITUTE_COACH => $this->applySubstitute($user, $attributes, $session),
                ScheduleException::TYPE_EXTRA_SESSION => $this->applyExtra($user, $attributes),
                default => throw new ApiException('VALIDATION_ERROR', 'Jenis exception tidak dikenali', 422),
            };
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(User $user, string $id, array $attributes): ScheduleException
    {
        $this->ensureTenant($user);
        $this->ensureCanManage($user);

        $exception = $this->exceptions->findByTenant($user, $id);

        if ($exception === null) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Exception jadwal tidak ditemukan', 404);
        }

        if (array_key_exists('notes', $attributes)) {
            return $this->exceptions->update($exception, ['notes' => $attributes['notes']]);
        }

        throw new ApiException('VALIDATION_ERROR', 'Exception yang sudah diterapkan hanya dapat mengubah catatan', 422);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function applyCancel(array $attributes, ?TrainingSession $session): ScheduleException
    {
        $templateId = $attributes['schedule_template_id'] ?? $session?->schedule_template_id;

        if ($session === null && $templateId === null) {
            throw new ApiException('VALIDATION_ERROR', 'Pembatalan membutuhkan template atau sesi', 422);
        }

        if ($session !== null) {
            $this->sessions->update($session, [
                'status' => TrainingSession::STATUS_CANCELLED,
                'notes' => $attributes['notes'] ?? 'Dibatalkan',
            ]);
            $this->generator->notifyChange($session, 'cancelled');
        }

        $attributes['schedule_template_id'] = $templateId;
        $attributes['training_session_id'] = $session?->id;
        $attributes['squad_id'] = $session !== null ? $session->squad_id : ($attributes['squad_id'] ?? null);

        return $this->exceptions->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function applyReschedule(array $attributes, ?TrainingSession $session): ScheduleException
    {
        $session ??= $this->requireSession();
        $start = $attributes['start_time'] ?? $session->start_time;
        $end = $attributes['end_time'] ?? $session->end_time;
        $this->assertRange($start, $end);

        $this->conflicts->assertNoOverlap(
            (string) $session->tenant_id,
            (string) $session->squad_id,
            $session->coach_profile_id !== null ? (string) $session->coach_profile_id : null,
            $session->session_date->toDateString(),
            $start,
            $end,
            (string) $session->id,
        );

        $updated = $this->sessions->update($session, [
            'start_time' => $this->conflicts->normalizeTime($start),
            'end_time' => $this->conflicts->normalizeTime($end),
        ]);
        $this->generator->notifyChange($updated, 'updated');

        $attributes['training_session_id'] = $updated->id;
        $attributes['squad_id'] = $updated->squad_id;
        $attributes['start_time'] = $updated->start_time;
        $attributes['end_time'] = $updated->end_time;

        return $this->exceptions->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function applyRelocate(array $attributes, ?TrainingSession $session): ScheduleException
    {
        $session ??= $this->requireSession();

        if (! isset($attributes['location'])) {
            throw new ApiException('VALIDATION_ERROR', 'Lokasi baru wajib diisi', 422);
        }

        $updated = $this->sessions->update($session, ['location' => $attributes['location']]);
        $this->generator->notifyChange($updated, 'updated');

        $attributes['training_session_id'] = $updated->id;
        $attributes['squad_id'] = $updated->squad_id;

        return $this->exceptions->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function applySubstitute(User $user, array $attributes, ?TrainingSession $session): ScheduleException
    {
        $session ??= $this->requireSession();
        $coachId = $attributes['coach_profile_id'] ?? null;

        if ($coachId === null) {
            throw new ApiException('VALIDATION_ERROR', 'Pelatih pengganti wajib dipilih', 422);
        }

        $coach = CoachProfile::query()->whereKey($coachId)->first();

        if ($coach === null || (string) $coach->tenant_id !== (string) $user->tenant_id) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Pelatih tidak ditemukan pada SSB ini', 404);
        }

        $this->conflicts->assertNoOverlap(
            (string) $session->tenant_id,
            (string) $session->squad_id,
            (string) $coach->id,
            $session->session_date->toDateString(),
            $session->start_time,
            $session->end_time,
            (string) $session->id,
        );

        $updated = $this->sessions->update($session, ['coach_profile_id' => $coach->id]);
        $this->generator->notifyChange($updated, 'updated');

        $attributes['training_session_id'] = $updated->id;
        $attributes['squad_id'] = $updated->squad_id;

        return $this->exceptions->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function applyExtra(User $user, array $attributes): ScheduleException
    {
        $squad = Squad::query()->whereKey($attributes['squad_id'] ?? null)->first();

        if ($squad === null || (string) $squad->tenant_id !== (string) $user->tenant_id) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Squad tidak ditemukan pada SSB ini', 404);
        }

        $start = $attributes['start_time'] ?? null;
        $end = $attributes['end_time'] ?? null;

        if ($start === null || $end === null || ! isset($attributes['applies_on'])) {
            throw new ApiException('VALIDATION_ERROR', 'Sesi tambahan membutuhkan tanggal, jam mulai, dan jam selesai', 422);
        }

        $this->assertRange($start, $end);

        $coachId = $attributes['coach_profile_id'] ?? null;
        $this->conflicts->assertNoOverlap(
            (string) $user->tenant_id,
            (string) $squad->id,
            $coachId !== null ? (string) $coachId : null,
            $attributes['applies_on'],
            $start,
            $end,
        );

        $session = $this->sessions->create([
            'tenant_id' => $user->tenant_id,
            'schedule_template_id' => null,
            'squad_id' => $squad->id,
            'coach_profile_id' => $coachId,
            'session_date' => $attributes['applies_on'],
            'start_time' => $this->conflicts->normalizeTime($start),
            'end_time' => $this->conflicts->normalizeTime($end),
            'location' => $attributes['location'] ?? null,
            'status' => TrainingSession::STATUS_SCHEDULED,
            'notes' => $attributes['notes'] ?? 'Sesi tambahan',
        ]);

        $this->generator->notifyChange($session, 'extra');

        $attributes['training_session_id'] = $session->id;
        $attributes['squad_id'] = $squad->id;
        $attributes['start_time'] = $session->start_time;
        $attributes['end_time'] = $session->end_time;

        return $this->exceptions->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function resolveSession(User $user, array $attributes): ?TrainingSession
    {
        if (isset($attributes['training_session_id'])) {
            $session = $this->sessions->findByTenant($user, $attributes['training_session_id']);

            if ($session === null) {
                throw new ApiException('RESOURCE_NOT_FOUND', 'Sesi latihan tidak ditemukan', 404);
            }

            return $session;
        }

        if (isset($attributes['schedule_template_id'], $attributes['applies_on'])) {
            $template = $this->templates->findByTenant($user, $attributes['schedule_template_id']);

            if ($template === null) {
                throw new ApiException('RESOURCE_NOT_FOUND', 'Template jadwal tidak ditemukan', 404);
            }

            return $this->sessions->findByTemplateAndDate((string) $template->id, $attributes['applies_on']);
        }

        return null;
    }

    private function requireSession(): never
    {
        throw new ApiException(
            'RESOURCE_NOT_FOUND',
            'Sesi latihan untuk tanggal tersebut belum ada. Jalankan generator atau buat sesi tambahan.',
            404,
        );
    }

    private function assertRange(mixed $start, mixed $end): void
    {
        if ($this->conflicts->normalizeTime($start) >= $this->conflicts->normalizeTime($end)) {
            throw new ApiException('SCHEDULE_INVALID_RANGE', 'Jam selesai harus setelah jam mulai', 422);
        }
    }

    private function ensureTenant(User $user): void
    {
        if ($user->tenant_id === null) {
            throw new ApiException('FORBIDDEN_ROLE', 'Akun belum terhubung ke SSB', 403);
        }
    }

    private function ensureCanManage(User $user): void
    {
        if (! $user->can('manage', TrainingScheduleTemplate::class)) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin mengelola exception jadwal', 403);
        }
    }
}
