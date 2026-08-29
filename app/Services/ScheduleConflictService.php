<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\TrainingSession;
use DateTimeInterface;

class ScheduleConflictService
{
    public function assertNoOverlap(
        string $tenantId,
        string $squadId,
        ?string $coachProfileId,
        string $date,
        mixed $startTime,
        mixed $endTime,
        ?string $ignoreSessionId = null,
    ): void {
        $start = $this->normalizeTime($startTime);
        $end = $this->normalizeTime($endTime);

        if ($start >= $end) {
            throw new ApiException(
                'SCHEDULE_INVALID_RANGE',
                'Jam selesai harus setelah jam mulai',
                422,
            );
        }

        $candidates = TrainingSession::query()
            ->withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->whereDate('session_date', $date)
            ->where('status', '!=', TrainingSession::STATUS_CANCELLED)
            ->when($ignoreSessionId !== null, fn ($query) => $query->whereKeyNot($ignoreSessionId))
            ->where(function ($query) use ($squadId, $coachProfileId): void {
                $query->where('squad_id', $squadId);

                if ($coachProfileId !== null) {
                    $query->orWhere('coach_profile_id', $coachProfileId);
                }
            })
            ->get();

        foreach ($candidates as $session) {
            if (! $this->overlaps($start, $end, $session->start_time, $session->end_time)) {
                continue;
            }

            if ((string) $session->squad_id === $squadId) {
                throw new ApiException(
                    'SCHEDULE_SQUAD_OVERLAP',
                    'Squad sudah memiliki sesi pada jam tersebut',
                    409,
                );
            }

            throw new ApiException(
                'SCHEDULE_COACH_OVERLAP',
                'Pelatih sudah memiliki sesi pada jam tersebut',
                409,
            );
        }
    }

    public function normalizeTime(mixed $time): string
    {
        if ($time instanceof DateTimeInterface) {
            return $time->format('H:i:s');
        }

        $value = (string) $time;

        if (strlen($value) === 5) {
            return $value . ':00';
        }

        return $value;
    }

    public function overlaps(mixed $startA, mixed $endA, mixed $startB, mixed $endB): bool
    {
        $startA = $this->normalizeTime($startA);
        $endA = $this->normalizeTime($endA);
        $startB = $this->normalizeTime($startB);
        $endB = $this->normalizeTime($endB);

        return $startA < $endB && $startB < $endA;
    }
}
