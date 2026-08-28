<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\AgeGroup;
use App\Models\Squad;
use App\Models\SquadPromotionRun;
use App\Models\Student;
use App\Models\StudentSquadMembership;
use App\Models\TrainingPeriod;
use App\Models\User;
use App\Repositories\Contracts\AgeGroupRepositoryInterface;
use App\Repositories\Contracts\PromotionRepositoryInterface;
use App\Repositories\Contracts\SquadMembershipRepositoryInterface;
use App\Repositories\Contracts\SquadRepositoryInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PlayerPromotionService
{
    public function __construct(
        private PromotionRepositoryInterface $promotions,
        private AgeGroupRepositoryInterface $ageGroups,
        private SquadRepositoryInterface $squads,
        private SquadMembershipRepositoryInterface $memberships,
    ) {}

    /**
     * Dry run that shows where every active student would land.
     *
     * @param  array<string, mixed>  $filters
     * @return array{training_period: TrainingPeriod, items: list<array<string, mixed>>, summary: array<string, int>}
     */
    public function preview(User $user, array $filters): array
    {
        $this->ensurePromote($user);
        $tenantId = (string) $user->tenant_id;
        $period = $this->resolveTrainingPeriod($tenantId, $filters['training_period_id'] ?? null);

        $ageGroups = $this->ageGroups->activeForTenant($tenantId);
        $squads = $this->squads->forTrainingPeriod($tenantId, (string) $period->getKey());
        $items = [];
        $summary = ['promoted' => 0, 'unchanged' => 0, 'skipped' => 0];

        foreach ($this->promotions->candidates($tenantId) as $student) {
            $item = $this->resolveCandidate($student, $ageGroups, $squads);
            $summary[$item['action']]++;
            $items[] = $item;
        }

        return ['training_period' => $period, 'items' => $items, 'summary' => $summary];
    }

    /**
     * Apply the preview inside one transaction. Replaying the same idempotency
     * key returns the first run instead of promoting twice.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function promote(User $user, array $attributes): SquadPromotionRun
    {
        $this->ensurePromote($user);
        $tenantId = (string) $user->tenant_id;
        $idempotencyKey = (string) $attributes['idempotency_key'];

        $existing = $this->promotions->findRunByKey($tenantId, $idempotencyKey);

        if ($existing !== null) {
            return $existing;
        }

        $period = $this->resolveTrainingPeriod($tenantId, $attributes['training_period_id'] ?? null);
        $effectiveDate = Carbon::parse($attributes['effective_date'] ?? now()->toDateString());
        $preview = $this->preview($user, ['training_period_id' => $period->getKey()]);

        return DB::transaction(function () use ($tenantId, $user, $period, $effectiveDate, $idempotencyKey, $preview): SquadPromotionRun {
            $promoted = 0;

            foreach ($preview['items'] as $item) {
                if ($item['action'] !== 'promoted') {
                    continue;
                }

                if ($item['current_membership_id'] !== null) {
                    $current = $this->memberships->findByTenant($user, (string) $item['current_membership_id']);

                    if ($current !== null) {
                        $this->memberships->update($current, [
                            'ends_at' => $effectiveDate->toDateString(),
                            'status' => StudentSquadMembership::STATUS_TRANSFERRED,
                        ]);
                    }
                }

                $this->memberships->create([
                    'tenant_id' => $tenantId,
                    'student_id' => $item['student_id'],
                    'squad_id' => $item['target_squad_id'],
                    'starts_at' => $effectiveDate->toDateString(),
                    'status' => StudentSquadMembership::STATUS_ACTIVE,
                    'notes' => 'Promosi otomatis',
                ]);

                $promoted++;
            }

            return $this->promotions->createRun([
                'tenant_id' => $tenantId,
                'training_period_id' => $period->getKey(),
                'executed_by' => $user->getKey(),
                'idempotency_key' => $idempotencyKey,
                'effective_date' => $effectiveDate->toDateString(),
                'promoted_count' => $promoted,
                'summary' => $preview['summary'],
            ]);
        });
    }

    /**
     * @param  Collection<int, AgeGroup>  $ageGroups
     * @param  Collection<int, Squad>  $squads
     * @return array<string, mixed>
     */
    private function resolveCandidate(Student $student, Collection $ageGroups, Collection $squads): array
    {
        $current = $student->squadMemberships->first();
        $item = [
            'student_id' => (string) $student->getKey(),
            'student_name' => $student->name,
            'birth_year' => $student->birth_year,
            'current_membership_id' => $current === null ? null : (string) $current->getKey(),
            'current_squad_id' => $current === null ? null : (string) $current->squad_id,
            'current_squad_name' => $current?->squad?->name,
            'target_squad_id' => null,
            'target_squad_name' => null,
            'action' => 'skipped',
            'reason' => null,
        ];

        if ($student->birth_year === null) {
            $item['reason'] = 'Tahun lahir belum diisi';

            return $item;
        }

        $ageGroup = $ageGroups->first(fn (AgeGroup $group): bool => $group->acceptsBirthYear((int) $student->birth_year));

        if ($ageGroup === null) {
            $item['reason'] = 'Tidak ada kelompok usia yang cocok';

            return $item;
        }

        $target = $squads
            ->where('age_group_id', $ageGroup->getKey())
            ->first(fn (Squad $squad): bool => $squad->capacity === null
                || (int) ($squad->active_members_count ?? 0) < $squad->capacity);

        if ($target === null) {
            $item['reason'] = "Tidak ada squad tersedia untuk kelompok {$ageGroup->code}";

            return $item;
        }

        $item['target_squad_id'] = (string) $target->getKey();
        $item['target_squad_name'] = $target->name;

        if ($current !== null && (string) $current->squad_id === (string) $target->getKey()) {
            $item['action'] = 'unchanged';
            $item['reason'] = 'Sudah berada di squad tujuan';

            return $item;
        }

        $item['action'] = 'promoted';
        $target->active_members_count = (int) ($target->active_members_count ?? 0) + 1;

        return $item;
    }

    private function resolveTrainingPeriod(string $tenantId, ?string $trainingPeriodId): TrainingPeriod
    {
        $period = $trainingPeriodId === null
            ? $this->promotions->activeTrainingPeriod($tenantId)
            : $this->promotions->findTrainingPeriod($tenantId, $trainingPeriodId);

        if ($period === null) {
            throw new ApiException('TRAINING_PERIOD_NOT_FOUND', 'Periode latihan tujuan tidak ditemukan', 404);
        }

        return $period;
    }

    private function ensurePromote(User $user): void
    {
        if ($user->tenant_id === null) {
            throw new ApiException('FORBIDDEN_ROLE', 'Akun belum terhubung ke SSB', 403);
        }

        if (! $user->can('promote', Squad::class)) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin menjalankan promosi', 403);
        }
    }
}
