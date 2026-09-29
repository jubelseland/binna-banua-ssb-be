<?php

namespace App\Services;

use App\Models\CoachAttendanceEntry;
use App\Models\EmployeeAttendanceEntry;
use App\Models\EmployeeLeaveRequest;
use App\Models\FinancePaymentAttempt;
use App\Models\Injury;
use App\Models\Notification;
use App\Models\StudentAttendanceEntry;
use App\Models\StudentLeaveRequest;
use App\Models\TrainingSession;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

class NotificationDestinationResolver
{
    public function forFilament(Notification $notification): ?string
    {
        if ($trainingUrl = $this->trainingSessionNotificationUrl($notification)) {
            return $trainingUrl;
        }

        if ($financeUrl = $this->financePaymentNotificationUrl($notification)) {
            return $financeUrl;
        }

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

        $sourceIndexRoutes = [
            StudentAttendanceEntry::class => 'filament.ssb.resources.student-attendances.index',
            CoachAttendanceEntry::class => 'filament.ssb.resources.coach-attendances.index',
            EmployeeAttendanceEntry::class => 'filament.ssb.resources.employee-attendances.index',
            StudentLeaveRequest::class => 'filament.ssb.resources.student-leaves.index',
            EmployeeLeaveRequest::class => 'filament.ssb.resources.employee-leaves.index',
            Injury::class => 'filament.ssb.resources.injuries.index',
        ];

        if ($notification->source_id !== null && isset($sourceIndexRoutes[$notification->source_type])) {
            $routeName = $sourceIndexRoutes[$notification->source_type];

            if (Route::has($routeName)) {
                return route($routeName, ['search' => $notification->source_id]);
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
            str_starts_with($notification->type, 'finance_') => 'filament.ssb.resources.finance-payment-attempts.index',
            str_starts_with($notification->type, 'marketplace_order_') => 'filament.ssb.resources.marketplace-orders.index',
            $notification->type === 'announcement' => 'filament.ssb.resources.announcements.index',
            default => null,
        };

        return $routeName !== null && Route::has($routeName) ? route($routeName) : null;
    }

    private function financePaymentNotificationUrl(Notification $notification): ?string
    {
        if ($notification->type !== 'finance_payment_attempt_created') {
            return null;
        }

        $attempt = $this->notificationSource($notification, FinancePaymentAttempt::class, 'payment_attempt_id', ['financeBill']);
        $routeName = 'filament.ssb.resources.finance-payment-attempts.index';

        if (! $attempt instanceof FinancePaymentAttempt || ! Route::has($routeName)) {
            return null;
        }

        return route($routeName, ['search' => $attempt->getKey()]);
    }

    private function trainingSessionNotificationUrl(Notification $notification): ?string
    {
        $session = null;

        if (in_array($notification->type, ['coach_check_in', 'coach_check_out'], true)) {
            $entry = $this->notificationSource($notification, CoachAttendanceEntry::class, 'coach_attendance_id', ['trainingSession.squad']);
            $session = $entry?->trainingSession;
        }

        if ($session === null && (str_starts_with($notification->type, 'training_schedule_') || $notification->source_type === TrainingSession::class)) {
            $session = $this->notificationSource($notification, TrainingSession::class, 'training_session_id', ['squad']);
        }

        if (! $session instanceof TrainingSession || ! Route::has('filament.ssb.resources.training-sessions.index')) {
            return null;
        }

        $query = [
            'notification_session_id' => (string) $session->getKey(),
            'notification_date' => $session->session_date?->toDateString(),
        ];

        if ($session->squad !== null) {
            $query['notification_age_class_id'] = (string) $session->squad->age_class_id;
            $query['notification_squad_id'] = (string) $session->squad->getKey();
        }

        return route('filament.ssb.resources.training-sessions.index') . '?' . http_build_query($query);
    }

    /**
     * @param  list<string>  $with
     */
    private function notificationSource(Notification $notification, string $modelClass, string $dataKey, array $with = []): ?Model
    {
        $sourceId = $notification->source_type === $modelClass ? $notification->source_id : null;
        $sourceId ??= is_array($notification->data) ? ($notification->data[$dataKey] ?? null) : null;

        if (! filled($sourceId)) {
            return null;
        }

        return $modelClass::query()
            ->where('tenant_id', $notification->tenant_id)
            ->with($with)
            ->whereKey($sourceId)
            ->first();
    }
}
