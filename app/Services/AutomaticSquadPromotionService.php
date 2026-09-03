<?php

namespace App\Services;

use App\Models\PromotionRun;
use App\Models\SquadProgressionRule;
use App\Models\StudentSquadMembership;
use App\Models\Tenant;
use App\Models\TrainingPeriod;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class AutomaticSquadPromotionService
{
    public function runForPeriod(Tenant $tenant, TrainingPeriod $period): ?PromotionRun
    {
        if ((string) $period->tenant_id !== (string) $tenant->getKey()) {
            return null;
        }

        $idempotencyKey = 'automatic:' . $period->getKey();

        return DB::transaction(function () use ($tenant, $period, $idempotencyKey): ?PromotionRun {
            $existing = PromotionRun::query()
                ->where('tenant_id', $tenant->getKey())
                ->where('training_period_id', $period->getKey())
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $actor = $this->systemActor($tenant);

            if ($actor === null) {
                return null;
            }

            $effectiveDate = Carbon::parse($period->start_date);
            $summary = ['promoted' => [], 'skipped' => []];
            $memberships = StudentSquadMembership::query()
                ->where('tenant_id', $tenant->getKey())
                ->where('status', StudentSquadMembership::STATUS_ACTIVE)
                ->with([
                    'student',
                    'squad.ageClass',
                    'squad.progressionRulesFrom.toSquad.ageClass',
                ])
                ->lockForUpdate()
                ->get();

            foreach ($memberships as $membership) {
                $rule = $membership->squad?->progressionRulesFrom
                    ?->first(fn (SquadProgressionRule $candidate): bool => $candidate->is_active);
                $target = $rule?->toSquad;
                $fromAge = $membership->squad?->ageClass?->age;
                $toAge = $target?->ageClass?->age;
                $studentAge = $membership->student?->birth_date?->diffInYears($effectiveDate);

                if ($target === null) {
                    $summary['skipped'][] = [
                        'student_id' => $membership->student_id,
                        'reason' => 'rule_not_found',
                    ];

                    continue;
                }

                if ((string) $target->tenant_id !== (string) $tenant->getKey()
                    || ! $target->is_active
                    || $fromAge === null
                    || $toAge === null
                    || $toAge !== $fromAge + 1) {
                    $summary['skipped'][] = [
                        'student_id' => $membership->student_id,
                        'reason' => 'destination_age_invalid',
                        'to_squad_id' => $target->getKey(),
                    ];

                    continue;
                }

                if ($toAge !== $fromAge + 1 || $studentAge !== $toAge) {
                    $summary['skipped'][] = [
                        'student_id' => $membership->student_id,
                        'reason' => 'student_age_invalid',
                        'to_squad_id' => $target->getKey(),
                    ];

                    continue;
                }

                $membership->update([
                    'status' => StudentSquadMembership::STATUS_ENDED,
                    'ends_at' => $effectiveDate->toDateString(),
                ]);
                StudentSquadMembership::query()->create([
                    'tenant_id' => $tenant->getKey(),
                    'student_id' => $membership->student_id,
                    'squad_id' => $target->getKey(),
                    'starts_at' => $effectiveDate->toDateString(),
                    'status' => StudentSquadMembership::STATUS_ACTIVE,
                    'source' => StudentSquadMembership::SOURCE_PROMOTION,
                    'notes' => 'Kenaikan Tim otomatis pada awal periode ' . $period->name,
                ]);
                $summary['promoted'][] = [
                    'student_id' => $membership->student_id,
                    'from_squad_id' => $membership->squad_id,
                    'to_squad_id' => $target->getKey(),
                ];
            }

            return PromotionRun::query()->create([
                'tenant_id' => $tenant->getKey(),
                'training_period_id' => $period->getKey(),
                'from_reference_year' => $period->reference_year - 1,
                'to_reference_year' => $period->reference_year,
                'effective_date' => $effectiveDate->toDateString(),
                'idempotency_key' => $idempotencyKey,
                'executed_by' => $actor->getKey(),
                'executed_at' => now(),
                'promoted_count' => count($summary['promoted']),
                'summary' => $summary,
                'created_at' => now(),
            ]);
        });
    }

    private function systemActor(Tenant $tenant): ?User
    {
        return $tenant->users()
            ->where('is_active', true)
            ->whereHas('roles', fn (Builder $query): Builder => $query->where('code', 'admin'))
            ->orderBy('created_at')
            ->first()
            ?? $tenant->users()->where('is_active', true)->orderBy('created_at')->first();
    }
}
