<?php

namespace App\Repositories\Contracts;

use App\Models\SquadPromotionRun;
use App\Models\Student;
use App\Models\TrainingPeriod;
use Illuminate\Support\Collection;

interface PromotionRepositoryInterface
{
    /**
     * Active students eligible for promotion, with their current membership preloaded.
     *
     * @return Collection<int, Student>
     */
    public function candidates(string $tenantId): Collection;

    public function findRunByKey(string $tenantId, string $idempotencyKey): ?SquadPromotionRun;

    /** @param array<string, mixed> $attributes */
    public function createRun(array $attributes): SquadPromotionRun;

    public function findTrainingPeriod(string $tenantId, string $trainingPeriodId): ?TrainingPeriod;

    public function activeTrainingPeriod(string $tenantId): ?TrainingPeriod;
}
