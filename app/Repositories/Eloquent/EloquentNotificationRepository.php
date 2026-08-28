<?php

namespace App\Repositories\Eloquent;

use App\Models\User;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;

class EloquentNotificationRepository implements NotificationRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, DatabaseNotification>
     */
    public function paginateForUser(User $user, array $filters, int $perPage, string $sort): LengthAwarePaginator
    {
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';

        return $this->accessibleQuery($user)
            ->when(isset($filters['read']), function (Builder $query) use ($filters): Builder {
                return $filters['read']
                    ? $query->whereNotNull('read_at')
                    : $query->whereNull('read_at');
            })
            ->orderBy('created_at', $direction)
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findForUser(User $user, string $id): ?DatabaseNotification
    {
        $notification = $this->accessibleQuery($user)->whereKey($id)->first();

        return $notification instanceof DatabaseNotification ? $notification : null;
    }

    public function markAsRead(DatabaseNotification $notification): void
    {
        $notification->markAsRead();
    }

    public function unreadCount(User $user): int
    {
        return $this->accessibleQuery($user)
            ->whereNull('read_at')
            ->count();
    }

    public function markAllAsRead(User $user): int
    {
        return $this->accessibleQuery($user)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    /** @return Builder<DatabaseNotification> */
    private function accessibleQuery(User $user): Builder
    {
        return DatabaseNotification::query()
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $user->getKey());
    }
}
