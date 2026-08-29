<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\CoachProfile;
use App\Models\Squad;
use App\Models\TrainingScheduleTemplate;
use App\Models\TrainingSession;
use App\Models\User;
use App\Repositories\Contracts\TrainingScheduleTemplateRepositoryInterface;
use App\Repositories\Contracts\TrainingSessionRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ScheduleTemplateService
{
    public function __construct(
        private TrainingScheduleTemplateRepositoryInterface $templates,
        private TrainingSessionRepositoryInterface $sessions,
        private TrainingSessionGenerator $generator,
        private ScheduleConflictService $conflicts,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, TrainingScheduleTemplate>
     */
    public function paginate(User $user, array $filters): LengthAwarePaginator
    {
        $this->ensureTenant($user);
        $this->ensureCanView($user);

        return $this->templates->paginateForTenant(
            $user,
            $filters,
            (int) ($filters['per_page'] ?? 15),
            (string) ($filters['sort'] ?? 'day_of_week'),
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(User $user, array $attributes): TrainingScheduleTemplate
    {
        $this->ensureTenant($user);
        $this->ensureCanManage($user);

        $squad = Squad::query()->whereKey($attributes['squad_id'])->first();
        $coach = CoachProfile::query()->whereKey($attributes['coach_profile_id'])->first();

        if ($squad === null || $coach === null) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Squad atau pelatih tidak ditemukan', 404);
        }

        if ((string) $squad->tenant_id !== (string) $user->tenant_id || (string) $coach->tenant_id !== (string) $user->tenant_id) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Squad atau pelatih tidak ditemukan', 404);
        }

        $this->assertTimeRange($attributes['start_time'], $attributes['end_time']);

        $attributes['tenant_id'] = $user->tenant_id;
        $attributes['training_period_id'] = $squad->training_period_id;
        $attributes['start_time'] = $this->conflicts->normalizeTime($attributes['start_time']);
        $attributes['end_time'] = $this->conflicts->normalizeTime($attributes['end_time']);
        $attributes['is_active'] = $attributes['is_active'] ?? true;

        return DB::transaction(function () use ($attributes): TrainingScheduleTemplate {
            $template = $this->templates->create($attributes);
            $this->generator->generateForTemplate($template);

            return $template->refresh()->load(['squad', 'coachProfile.employee', 'trainingPeriod']);
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(User $user, string $id, array $attributes): TrainingScheduleTemplate
    {
        $this->ensureTenant($user);
        $this->ensureCanManage($user);

        $template = $this->templates->findByTenant($user, $id);

        if ($template === null) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Template jadwal tidak ditemukan', 404);
        }

        if (isset($attributes['start_time'], $attributes['end_time'])) {
            $this->assertTimeRange($attributes['start_time'], $attributes['end_time']);
        }

        if (isset($attributes['start_time'])) {
            $attributes['start_time'] = $this->conflicts->normalizeTime($attributes['start_time']);
        }

        if (isset($attributes['end_time'])) {
            $attributes['end_time'] = $this->conflicts->normalizeTime($attributes['end_time']);
        }

        return DB::transaction(function () use ($template, $attributes): TrainingScheduleTemplate {
            $updated = $this->templates->update($template, $attributes);
            $this->syncFutureSessions($updated);
            $this->generator->generateForTemplate($updated);

            return $updated;
        });
    }

    private function syncFutureSessions(TrainingScheduleTemplate $template): void
    {
        $today = $this->generator->tenantToday((string) $template->tenant_id);

        TrainingSession::query()
            ->withoutGlobalScopes()
            ->where('schedule_template_id', $template->id)
            ->where('status', TrainingSession::STATUS_SCHEDULED)
            ->whereDate('session_date', '>=', $today)
            ->get()
            ->each(function (TrainingSession $session) use ($template): void {
                $this->conflicts->assertNoOverlap(
                    (string) $template->tenant_id,
                    (string) $template->squad_id,
                    (string) $template->coach_profile_id,
                    $session->session_date->toDateString(),
                    $template->start_time,
                    $template->end_time,
                    (string) $session->id,
                );

                $this->sessions->update($session, [
                    'coach_profile_id' => $template->coach_profile_id,
                    'start_time' => $this->conflicts->normalizeTime($template->start_time),
                    'end_time' => $this->conflicts->normalizeTime($template->end_time),
                    'location' => $template->location,
                ]);
            });
    }

    private function assertTimeRange(mixed $start, mixed $end): void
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

    private function ensureCanView(User $user): void
    {
        if (! $user->can('viewAny', TrainingScheduleTemplate::class)) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin melihat template jadwal', 403);
        }
    }

    private function ensureCanManage(User $user): void
    {
        if (! $user->can('manage', TrainingScheduleTemplate::class)) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin mengelola template jadwal', 403);
        }
    }
}
