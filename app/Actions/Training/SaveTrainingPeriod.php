<?php

namespace App\Actions\Training;

use App\Exceptions\ApiException;
use App\Models\Tenant;
use App\Models\TrainingPeriod;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class SaveTrainingPeriod
{
    /** @param array<string, mixed> $data */
    public function __invoke(User $user, array $data, ?TrainingPeriod $period = null, ?string $permission = null): TrainingPeriod
    {
        $permission ??= $period === null ? 'training_period.create' : 'training_period.update';

        if ($user->tenant_id === null || (! $user->hasRole('admin') && ! $user->hasPermission($permission))) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin mengelola periode latihan', 403);
        }

        $start = Carbon::parse($data['start_date'] ?? $period?->start_date);
        $end = Carbon::parse($data['end_date'] ?? $period?->end_date);

        if ($end->lt($start)) {
            throw new ApiException('TRAINING_PERIOD_INVALID_RANGE', 'Tanggal selesai tidak boleh mendahului tanggal mulai', 422);
        }

        return DB::transaction(function () use ($user, $data, $period, $start, $end): TrainingPeriod {
            Tenant::query()
                ->whereKey($user->tenant_id)
                ->lockForUpdate()
                ->firstOrFail();

            $overlap = TrainingPeriod::query()
                ->where('tenant_id', $user->tenant_id)
                ->where('start_date', '<=', $end->toDateString())
                ->where('end_date', '>=', $start->toDateString())
                ->when($period !== null, fn ($query) => $query->where('id', '!=', $period->getKey()))
                ->exists();

            if ($overlap) {
                throw new ApiException('TRAINING_PERIOD_OVERLAP', 'Periode latihan overlap', 422);
            }

            $attributes = [
                'name' => $data['name'] ?? $period?->name,
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'reference_year' => $data['reference_year'] ?? $period?->reference_year,
                'is_active' => (bool) ($data['is_active'] ?? $period?->is_active ?? false),
            ];

            if ($attributes['is_active']) {
                TrainingPeriod::query()
                    ->where('tenant_id', $user->tenant_id)
                    ->when($period !== null, fn ($query) => $query->where('id', '!=', $period->getKey()))
                    ->update(['is_active' => false]);
            }

            if ($period === null) {
                return TrainingPeriod::query()->create(['tenant_id' => $user->tenant_id, ...$attributes]);
            }

            $period->update($attributes);

            return $period->refresh();
        });
    }
}
