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

    /**
     * @return array{module: string, event: string, status: string, statusColor: string, reference: ?string, url: ?string}
     */
    public function getNotificationDetails(SsbNotification $notification): array
    {
        $data = is_array($notification->data) ? $notification->data : [];
        $action = (string) ($data['action'] ?? '');
        $status = (string) ($data['status'] ?? '');

        return [
            'module' => $this->notificationModuleLabel($notification),
            'event' => $this->notificationEventLabel($notification, $action),
            'status' => $this->notificationStatusLabel($notification, $action, $status),
            'statusColor' => $this->notificationStatusColor($notification),
            'reference' => $this->notificationReference($data),
            'url' => $this->getNotificationUrl($notification),
        ];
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
        $data = is_array($notification->data) ? $notification->data : [];
        $action = (string) ($data['action'] ?? '');
        $status = (string) ($data['status'] ?? '');

        return match (true) {
            $action === 'cancelled',
            in_array($status, ['cancelled', 'rejected'], true),
            str_contains($notification->type, 'rejected'),
            str_contains($notification->type, 'cancelled') => 'danger',
            $action === 'completed',
            in_array($status, ['approved', 'coach_approved', 'completed', 'paid'], true),
            str_contains($notification->type, 'approved'),
            str_contains($notification->type, 'completed'),
            str_contains($notification->type, 'settled') => 'success',
            $action === 'attendance_opened',
            str_contains($notification->type, 'pending'),
            str_contains($notification->type, 'submitted') => 'warning',
            default => 'info',
        };
    }

    private function notificationModuleLabel(SsbNotification $notification): string
    {
        return match (true) {
            str_starts_with($notification->type, 'training_schedule_') => 'Sesi latihan',
            str_starts_with($notification->type, 'student_leave_') => 'Izin siswa',
            str_starts_with($notification->type, 'employee_leave_') => 'Izin Official/Pelatih',
            str_starts_with($notification->type, 'student_injury_') => 'Laporan cedera',
            str_starts_with($notification->type, 'student_attendance_') => 'Absensi siswa',
            str_starts_with($notification->type, 'finance_') => 'Keuangan',
            str_starts_with($notification->type, 'marketplace_order_') => 'Marketplace',
            $notification->type === 'announcement' => 'Pengumuman',
            default => 'Sistem SSB',
        };
    }

    private function notificationEventLabel(SsbNotification $notification, string $action): string
    {
        return match (true) {
            $action === 'attendance_opened' => 'Absensi sesi dibuka',
            $action === 'attendance_closed' => 'Absensi sesi ditutup',
            $action === 'completed' => 'Sesi diselesaikan',
            $action === 'cancelled' => 'Sesi dibatalkan',
            $action === 'updated' => 'Data diperbarui',
            $action === 'extra' => 'Sesi tambahan dibuat',
            $action !== '' => 'Status sesi diperbarui',
            $notification->type === 'announcement' => 'Pengumuman diterbitkan',
            str_ends_with($notification->type, '_auto_approved') => 'Disetujui otomatis',
            str_ends_with($notification->type, '_cancelled') => 'Data dibatalkan',
            str_ends_with($notification->type, '_recorded') => 'Absensi tercatat',
            str_ends_with($notification->type, '_submitted') => 'Pengajuan baru diterima',
            str_ends_with($notification->type, '_reviewed') => 'Status pengajuan diperbarui',
            str_ends_with($notification->type, '_created') => 'Data baru dibuat',
            str_ends_with($notification->type, '_settled') => 'Pembayaran diselesaikan',
            str_ends_with($notification->type, '_completed') => 'Transaksi diselesaikan',
            default => 'Pembaruan data',
        };
    }

    private function notificationStatusLabel(SsbNotification $notification, string $action, string $status): string
    {
        return match (true) {
            $action === 'attendance_opened' => 'Dibuka',
            $action === 'attendance_closed' => 'Ditutup',
            $action === 'completed', $status === 'completed' => 'Selesai',
            $status === 'paid' => 'Lunas',
            $action === 'cancelled', $status === 'cancelled' => 'Dibatalkan',
            $status === 'rejected' => 'Ditolak',
            $status === 'approved', $status === 'coach_approved' => 'Disetujui',
            $status === 'submitted', $status === 'pending' => 'Menunggu proses',
            $status === 'partially_paid' => 'Dibayar sebagian',
            $status === 'published' => 'Diterbitkan',
            $status === 'issued' => 'Diterbitkan',
            $status === 'overdue' => 'Jatuh tempo',
            $status === 'scheduled' => 'Terjadwal',
            $status === 'hadir', $status === 'present' => 'Hadir',
            $status === 'terlambat', $status === 'late' => 'Terlambat',
            $status === 'izin', $status === 'excused' => 'Izin',
            $status === 'sakit' => 'Sakit',
            $status === 'alpa', $status === 'absent' => 'Tidak hadir',
            $status !== '' => str($status)->replace('_', ' ')->headline()->toString(),
            str_contains($notification->type, 'approved') => 'Disetujui',
            str_contains($notification->type, 'rejected') => 'Ditolak',
            default => 'Informasi',
        };
    }

    private function notificationStatusColor(SsbNotification $notification): string
    {
        return $this->notificationStatus($notification);
    }

    /** @param array<string, mixed> $data */
    private function notificationReference(array $data): ?string
    {
        if (filled($data['order_number'] ?? null)) {
            return 'No. pesanan: ' . $data['order_number'];
        }

        if (filled($data['payment_attempt_id'] ?? null)) {
            return 'Referensi pembayaran tersedia';
        }

        if (filled($data['training_session_id'] ?? null)) {
            return 'Referensi sesi latihan tersedia';
        }

        if (filled($data['student_leave_id'] ?? null)) {
            return 'Referensi izin siswa tersedia';
        }

        if (filled($data['employee_leave_id'] ?? null)) {
            return 'Referensi izin Official/Pelatih tersedia';
        }

        if (filled($data['injury_id'] ?? null)) {
            return 'Referensi laporan cedera tersedia';
        }

        if (filled($data['announcement_id'] ?? null)) {
            return 'Referensi pengumuman tersedia';
        }

        return null;
    }
}
