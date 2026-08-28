<?php

namespace App\Repositories\Contracts;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Notifications\DatabaseNotification;

interface NotificationRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, DatabaseNotification>
     */
    public function paginateForUser(User $user, array $filters, int $perPage, string $sort): LengthAwarePaginator;

    public function findForUser(User $user, string $id): ?DatabaseNotification;

    public function markAsRead(DatabaseNotification $notification): void;

    public function unreadCount(User $user): int;

    public function markAllAsRead(User $user): int;
}
