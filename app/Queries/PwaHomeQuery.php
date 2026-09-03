<?php

namespace App\Queries;

use App\Models\HomeBanner;
use App\Models\Notification;
use App\Models\User;

final class PwaHomeQuery
{
    /**
     * @return array{actor_contexts: list<string>, banners: array<int, array<string, mixed>>, notifications: array<int, array<string, mixed>>}
     */
    public function for(User $user, array $actorContexts): array
    {
        return [
            'actor_contexts' => $actorContexts,
            'banners' => HomeBanner::query()
                ->where('tenant_id', $user->tenant_id)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get()
                ->toArray(),
            'notifications' => Notification::query()
                ->where('tenant_id', $user->tenant_id)
                ->where('user_id', $user->id)
                ->whereNull('read_at')
                ->latest('created_at')
                ->limit(5)
                ->get()
                ->toArray(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function bannersFor(User $user): array
    {
        return HomeBanner::query()
            ->where('tenant_id', $user->tenant_id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->toArray();
    }
}
