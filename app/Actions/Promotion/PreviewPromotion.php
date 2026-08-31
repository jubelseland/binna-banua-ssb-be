<?php

namespace App\Actions\Promotion;

use App\Exceptions\ApiException;
use App\Models\Squad;
use App\Models\Student;
use App\Models\StudentSquadMembership;
use App\Models\TrainingPeriod;
use App\Models\User;

final class PreviewPromotion
{
    /** @param array<string, mixed> $data */
    public function __invoke(User $user, array $data): array
    {
        $this->ensureAccess($user, 'promotion.preview');
        $this->period($user, $data['training_period_id']);

        $overrides = collect($data['overrides'] ?? [])
            ->mapWithKeys(fn (array $override): array => [$override['student_id'] => $override['squad_id']])
            ->all();

        if ($overrides !== [] && ! $user->hasRole('admin') && ! $user->hasPermission('promotion.override_destination')) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin mengubah tujuan promotion', 403);
        }

        foreach ($overrides as $studentId => $squadId) {
            if (! Student::query()->where('tenant_id', $user->tenant_id)->whereKey($studentId)->exists()
                || ! Squad::query()->where('tenant_id', $user->tenant_id)->whereKey($squadId)->exists()) {
                throw new ApiException('PROMOTION_OVERRIDE_INVALID', 'Override promotion tidak valid untuk tenant ini', 422);
            }
        }
        $rows = [];
        $memberships = StudentSquadMembership::query()
            ->where('tenant_id', $user->tenant_id)
            ->where('status', StudentSquadMembership::STATUS_ACTIVE)
            ->with(['student', 'squad.progressionRulesFrom.toSquad'])
            ->get();

        foreach ($memberships as $membership) {
            $override = $overrides[(string) $membership->student_id] ?? null;
            $rule = $membership->squad->progressionRulesFrom->first(fn ($candidate): bool => $candidate->is_active);
            $targetSquadId = $override ?? $rule?->to_squad_id;
            $targetSquad = $targetSquadId === null ? null : Squad::query()
                ->where('tenant_id', $user->tenant_id)
                ->whereKey($targetSquadId)
                ->first();

            $rows[] = [
                'student_id' => $membership->student_id,
                'student_name' => $membership->student?->name,
                'from_squad_id' => $membership->squad_id,
                'to_squad_id' => $targetSquad?->id,
                'status' => $targetSquad === null ? 'skipped' : ($override === null ? 'ready' : 'overridden'),
            ];
        }

        return $rows;
    }

    private function period(User $user, string $periodId): TrainingPeriod
    {
        $period = TrainingPeriod::query()
            ->where('tenant_id', $user->tenant_id)
            ->whereKey($periodId)
            ->first();

        if ($period === null) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Periode latihan tidak ditemukan', 404);
        }

        return $period;
    }

    private function ensureAccess(User $user, string $permission): void
    {
        if ($user->tenant_id === null || (! $user->hasRole('admin') && ! $user->hasPermission($permission))) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin menjalankan promotion', 403);
        }
    }
}
