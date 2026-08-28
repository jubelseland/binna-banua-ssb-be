<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\User;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Notifications\DatabaseNotification;

class NotificationService
{
    public function __construct(
        private NotificationRepositoryInterface $notifications,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, DatabaseNotification>
     */
    public function paginate(User $user, array $filters): LengthAwarePaginator
    {
        $this->ensureTenant($user);

        return $this->notifications->paginateForUser(
            $user,
            $filters,
            (int) ($filters['per_page'] ?? 15),
            (string) ($filters['sort'] ?? '-created_at'),
        );
    }

    public function markAsRead(User $user, string $id): void
    {
        $this->ensureTenant($user);
        $notification = $this->notifications->findForUser($user, $id);

        if ($notification === null) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Notifikasi tidak ditemukan', 404);
        }

        $this->notifications->markAsRead($notification);
    }

    public function unreadCount(User $user): int
    {
        $this->ensureTenant($user);

        return $this->notifications->unreadCount($user);
    }

    public function markAllAsRead(User $user): int
    {
        $this->ensureTenant($user);

        return $this->notifications->markAllAsRead($user);
    }

    private function ensureTenant(User $user): void
    {
        if ($user->tenant_id === null) {
            throw new ApiException('FORBIDDEN_ROLE', 'Akun belum terhubung ke SSB', 403);
        }
    }
}
