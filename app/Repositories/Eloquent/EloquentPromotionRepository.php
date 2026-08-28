<?php

namespace App\Repositories\Eloquent;

use App\Models\SquadPromotionRun;
use App\Models\Student;
use App\Models\TrainingPeriod;
use App\Repositories\Contracts\PromotionRepositoryInterface;
use Illuminate\Support\Collection;

class EloquentPromotionRepository implements PromotionRepositoryInterface
{
    public function candidates(string $tenantId): Collection
    {
        return Student::query()
            ->withoutGlobalScopes()
            ->where('students.tenant_id', $tenantId)
            ->where('status', 'active')
            ->with(['squadMemberships' => fn ($relation) => $relation->withoutGlobalScopes()->active()->with('squad.ageGroup')])
            ->orderBy('name')
            ->get();
    }

    public function findRunByKey(string $tenantId, string $idempotencyKey): ?SquadPromotionRun
    {
        return SquadPromotionRun::query()
            ->withoutGlobalScopes()
            ->where('squad_promotion_runs.tenant_id', $tenantId)
            ->where('idempotency_key', $idempotencyKey)
            ->first();
    }

    public function createRun(array $attributes): SquadPromotionRun
    {
        return SquadPromotionRun::query()->create($attributes);
    }

    public function findTrainingPeriod(string $tenantId, string $trainingPeriodId): ?TrainingPeriod
    {
        return TrainingPeriod::query()
            ->withoutGlobalScopes()
            ->where('training_periods.tenant_id', $tenantId)
            ->whereKey($trainingPeriodId)
            ->first();
    }

    public function activeTrainingPeriod(string $tenantId): ?TrainingPeriod
    {
        return TrainingPeriod::query()
            ->withoutGlobalScopes()
            ->where('training_periods.tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderByDesc('start_date')
            ->first();
    }
}
