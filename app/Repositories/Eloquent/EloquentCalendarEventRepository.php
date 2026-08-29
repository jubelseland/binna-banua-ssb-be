<?php

namespace App\Repositories\Eloquent;

use App\Models\CalendarEvent;
use App\Models\User;
use App\Repositories\Contracts\CalendarEventRepositoryInterface;
use Illuminate\Support\Collection;

class EloquentCalendarEventRepository implements CalendarEventRepositoryInterface
{
    /** @return Collection<int, CalendarEvent> */
    public function inRange(string $tenantId, string $from, string $to, ?string $squadId = null): Collection
    {
        return CalendarEvent::query()
            ->withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->whereDate('starts_on', '<=', $to)
            ->whereDate('ends_on', '>=', $from)
            ->when($squadId !== null, function ($query) use ($squadId) {
                $query->where(function ($inner) use ($squadId): void {
                    $inner->whereNull('squad_id')->orWhere('squad_id', $squadId);
                });
            })
            ->orderBy('starts_on')
            ->get();
    }

    public function findByTenant(User $user, string $id): ?CalendarEvent
    {
        return CalendarEvent::query()
            ->where('calendar_events.tenant_id', $user->tenant_id)
            ->whereKey($id)
            ->first();
    }

    public function create(array $attributes): CalendarEvent
    {
        return CalendarEvent::query()->create($attributes);
    }

    public function update(CalendarEvent $event, array $attributes): CalendarEvent
    {
        $event->update($attributes);

        return $event->refresh();
    }

    public function blocksTraining(string $tenantId, string $date, string $squadId): bool
    {
        return CalendarEvent::query()
            ->withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('affects_training', true)
            ->whereDate('starts_on', '<=', $date)
            ->whereDate('ends_on', '>=', $date)
            ->where(function ($query) use ($squadId): void {
                $query->whereNull('squad_id')->orWhere('squad_id', $squadId);
            })
            ->exists();
    }
}
