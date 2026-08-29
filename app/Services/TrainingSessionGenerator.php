<?php

namespace App\Services;

use App\Events\TrainingScheduleChanged;
use App\Exceptions\ApiException;
use App\Models\StudentSquadMembership;
use App\Models\TenantSetting;
use App\Models\TrainingScheduleTemplate;
use App\Models\TrainingSession;
use App\Models\User;
use App\Notifications\TrainingScheduleChangedNotification;
use App\Repositories\Contracts\CalendarEventRepositoryInterface;
use App\Repositories\Contracts\ScheduleExceptionRepositoryInterface;
use App\Repositories\Contracts\TrainingScheduleTemplateRepositoryInterface;
use App\Repositories\Contracts\TrainingSessionRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class TrainingSessionGenerator
{
    public function __construct(
        private TrainingScheduleTemplateRepositoryInterface $templates,
        private TrainingSessionRepositoryInterface $sessions,
        private CalendarEventRepositoryInterface $calendar,
        private ScheduleExceptionRepositoryInterface $exceptions,
        private ScheduleConflictService $conflicts,
    ) {}

    public function generateForTenant(string $tenantId, int $days = 14): int
    {
        $created = 0;
        [$from, $to] = $this->window($tenantId, $days);
        $templates = $this->templates->activeForTenant($tenantId, $from, $to);

        foreach ($this->dates($from, $to) as $date) {
            foreach ($templates as $template) {
                $created += $this->generateSlot($template, $date, throwOnConflict: false) ? 1 : 0;
            }
        }

        return $created;
    }

    public function generateForTemplate(TrainingScheduleTemplate $template, int $days = 14): int
    {
        $created = 0;
        [$from, $to] = $this->window((string) $template->tenant_id, $days);

        foreach ($this->dates($from, $to) as $date) {
            if ($this->generateSlot($template, $date, throwOnConflict: true)) {
                $created++;
            }
        }

        return $created;
    }

    public function notifyChange(TrainingSession $session, string $action): void
    {
        event(new TrainingScheduleChanged($session, $action));

        $this->recipients($session)->each(function (User $user) use ($session, $action): void {
            $user->notify(new TrainingScheduleChangedNotification($session, $action));
        });
    }

    public function tenantToday(string $tenantId): string
    {
        return now($this->timezone($tenantId))->toDateString();
    }

    public function timezone(string $tenantId): string
    {
        $setting = TenantSetting::query()->withoutGlobalScopes()->where('tenant_id', $tenantId)->first();

        return $setting?->timezone ?: 'Asia/Makassar';
    }

    /**
     * @return array{0: string, 1: string}
     */
    public function window(string $tenantId, int $days = 14): array
    {
        $from = CarbonImmutable::parse($this->tenantToday($tenantId), $this->timezone($tenantId))->startOfDay();

        return [$from->toDateString(), $from->addDays(max($days, 1) - 1)->toDateString()];
    }

    private function generateSlot(TrainingScheduleTemplate $template, string $date, bool $throwOnConflict): bool
    {
        $carbon = CarbonImmutable::parse($date);

        if (! $template->coversDate($carbon)) {
            return false;
        }

        if ($this->calendar->blocksTraining((string) $template->tenant_id, $date, (string) $template->squad_id)) {
            return false;
        }

        if ($this->exceptions->hasCancel((string) $template->id, $date)) {
            return false;
        }

        if ($this->sessions->findByTemplateAndDate((string) $template->id, $date) !== null) {
            return false;
        }

        try {
            $this->conflicts->assertNoOverlap(
                (string) $template->tenant_id,
                (string) $template->squad_id,
                (string) $template->coach_profile_id,
                $date,
                $template->start_time,
                $template->end_time,
            );
        } catch (ApiException $exception) {
            if ($throwOnConflict) {
                throw $exception;
            }

            return false;
        }

        $this->sessions->create([
            'tenant_id' => $template->tenant_id,
            'schedule_template_id' => $template->id,
            'squad_id' => $template->squad_id,
            'coach_profile_id' => $template->coach_profile_id,
            'session_date' => $date,
            'start_time' => $this->conflicts->normalizeTime($template->start_time),
            'end_time' => $this->conflicts->normalizeTime($template->end_time),
            'location' => $template->location,
            'status' => TrainingSession::STATUS_SCHEDULED,
        ]);

        return true;
    }

    /** @return Collection<int, User> */
    private function recipients(TrainingSession $session): Collection
    {
        $users = collect();
        $session->loadMissing(['coachProfile.employee.user', 'squad']);

        $coachUser = $session->coachProfile?->employee?->user;

        if ($coachUser instanceof User) {
            $users->push($coachUser);
        }

        StudentSquadMembership::query()
            ->withoutGlobalScopes()
            ->where('squad_id', $session->squad_id)
            ->active()
            ->with('student.user')
            ->get()
            ->each(function (StudentSquadMembership $membership) use ($users): void {
                $studentUser = $membership->student?->user;

                if ($studentUser instanceof User) {
                    $users->push($studentUser);
                }
            });

        return $users->unique('id')->values();
    }

    /** @return list<string> */
    private function dates(string $from, string $to): array
    {
        $dates = [];
        $cursor = CarbonImmutable::parse($from);
        $end = CarbonImmutable::parse($to);

        while ($cursor->lessThanOrEqualTo($end)) {
            $dates[] = $cursor->toDateString();
            $cursor = $cursor->addDay();
        }

        return $dates;
    }
}
