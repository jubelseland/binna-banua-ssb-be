<?php

namespace App\Livewire;

use App\Models\Notification as SsbNotification;
use App\Models\TrainingSession;
use Filament\Livewire\DatabaseNotifications as BaseDatabaseNotifications;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class SsbDatabaseNotifications extends BaseDatabaseNotifications
{
    private const NOTIFICATIONS_PER_PAGE = 20;

    public ?string $selectedNotificationId = null;

    public function getNotificationsQuery(): Builder | Relation
    {
        $user = $this->getUser();

        if (! $user instanceof Model || ! $user instanceof Authenticatable) {
            abort(401);
        }

        return $user->notifications()
            ->where('notifications.tenant_id', $user->getAttribute('tenant_id'))
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public function getNotifications(): Paginator
    {
        return $this->getNotificationsQuery()->simplePaginate(
            self::NOTIFICATIONS_PER_PAGE,
            pageName: 'database-notifications-page',
        );
    }

    public function markNotificationAsRead(string $id): void
    {
        if (! Str::isUuid($id)) {
            return;
        }

        $this->getNotificationsQuery()
            ->whereKey($id)
            ->update(['read_at' => now()]);
    }

    public function removeNotification(string $id): void
    {
        if (! Str::isUuid($id)) {
            return;
        }

        $this->getNotificationsQuery()
            ->whereKey($id)
            ->delete();
    }

    public function getNotification(DatabaseNotification | SsbNotification $notification): FilamentNotification
    {
        if ($notification instanceof DatabaseNotification) {
            return parent::getNotification($notification);
        }

        return FilamentNotification::make((string) $notification->getKey())
            ->title($notification->title_id ?? 'Notifikasi')
            ->body($notification->message_id ?? '')
            ->date($notification->created_at?->diffForHumans())
            ->status($this->notificationStatus($notification))
            ->icon(Heroicon::OutlinedBell);
    }

    public function openNotification(string $id): void
    {
        if (! Str::isUuid($id)) {
            return;
        }

        $notification = $this->getNotificationsQuery()->whereKey($id)->first();

        if (! $notification instanceof SsbNotification) {
            return;
        }

        if ($notification->unread()) {
            $notification->forceFill(['read_at' => now()])->save();
        }

        if ($url = $this->getNotificationUrl($notification)) {
            $this->redirect($url);

            return;
        }

        $this->selectedNotificationId = (string) $notification->getKey();
    }

    public function closeNotificationDetails(): void
    {
        $this->selectedNotificationId = null;
    }

    public function getSelectedNotification(): ?SsbNotification
    {
        if ($this->selectedNotificationId === null) {
            return null;
        }

        $notification = $this->getNotificationsQuery()
            ->whereKey($this->selectedNotificationId)
            ->first();

        return $notification instanceof SsbNotification ? $notification : null;
    }

    public function getNotificationUrl(SsbNotification $notification): ?string
    {
        $sourceRoutes = [
            'App\\Models\\Announcement' => 'filament.ssb.resources.announcements.view',
            'App\\Models\\FinanceBill' => 'filament.ssb.resources.finance-bills.view',
            'App\\Models\\MarketplaceOrder' => 'filament.ssb.resources.marketplace-orders.view',
        ];

        if ($notification->source_id !== null && isset($sourceRoutes[$notification->source_type])) {
            $routeName = $sourceRoutes[$notification->source_type];

            if (Route::has($routeName)) {
                return route($routeName, ['record' => $notification->source_id]);
            }
        }

        if ($notification->source_type === TrainingSession::class) {
            $routeName = 'filament.ssb.resources.training-sessions.index';

            return Route::has($routeName) ? route($routeName) : null;
        }

        $routeName = match (true) {
            str_starts_with($notification->type, 'training_schedule_') => 'filament.ssb.resources.training-sessions.index',
            str_starts_with($notification->type, 'student_leave_') => 'filament.ssb.resources.student-leaves.index',
            str_starts_with($notification->type, 'employee_leave_') => 'filament.ssb.resources.employee-leaves.index',
            str_starts_with($notification->type, 'student_injury_') => 'filament.ssb.resources.injuries.index',
            str_starts_with($notification->type, 'finance_') => 'filament.ssb.resources.finance-payments.index',
            str_starts_with($notification->type, 'marketplace_order_') => 'filament.ssb.resources.marketplace-orders.index',
            $notification->type === 'announcement' => 'filament.ssb.resources.announcements.index',
            default => null,
        };

        return $routeName !== null && Route::has($routeName) ? route($routeName) : null;
    }

    private function notificationStatus(SsbNotification $notification): string
    {
        $action = is_array($notification->data)
            ? (string) ($notification->data['action'] ?? '')
            : '';

        return match (true) {
            $action === 'cancelled',
            str_contains($notification->type, 'rejected'),
            str_contains($notification->type, 'cancelled') => 'danger',
            $action === 'completed',
            str_contains($notification->type, 'approved'),
            str_contains($notification->type, 'completed'),
            str_contains($notification->type, 'settled') => 'success',
            $action === 'attendance_opened',
            str_contains($notification->type, 'pending'),
            str_contains($notification->type, 'submitted') => 'warning',
            default => 'info',
        };
    }
}
