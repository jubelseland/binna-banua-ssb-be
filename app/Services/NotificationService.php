<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\CoachSquadAssignment;
use App\Models\Notification;
use App\Models\Student;
use App\Models\TrainingSession;
use App\Models\User;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class NotificationService
{
    public function __construct(
        private NotificationRepositoryInterface $notifications,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Notification>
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

    /**
     * @param  string|array{id?: string|null, en?: string|null}  $title
     * @param  string|array{id?: string|null, en?: string|null}  $message
     * @param  array<string, mixed>|null  $data
     */
    public function create(User $recipient, string $type, string | array $title, string | array $message, ?array $data = null, ?Model $source = null): Notification
    {
        $this->ensureTenant($recipient);

        return Notification::query()->create([
            'tenant_id' => $recipient->tenant_id,
            'user_id' => $recipient->getKey(),
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'data' => $data,
            'source_type' => $source === null ? null : $source::class,
            'source_id' => $source?->getKey(),
            'created_at' => now(),
        ]);
    }

    /**
     * @param  iterable<User>  $recipients
     * @param  string|array{id?: string|null, en?: string|null}  $title
     * @param  string|array{id?: string|null, en?: string|null}  $message
     * @param  array<string, mixed>|null  $data
     */
    public function createForUsers(iterable $recipients, string $type, string | array $title, string | array $message, ?array $data = null, ?Model $source = null): void
    {
        collect($recipients)
            ->filter(fn (mixed $recipient): bool => $recipient instanceof User)
            ->unique(fn (User $recipient): string => (string) $recipient->getKey())
            ->each(fn (User $recipient): Notification => $this->create($recipient, $type, $title, $message, $data, $source));
    }

    /** @return Collection<int, User> */
    public function usersWithRole(string $tenantId, string $roleCode): Collection
    {
        return User::query()
            ->where('tenant_id', $tenantId)
            ->whereHas('roles', fn ($query) => $query->where('roles.tenant_id', $tenantId)->where('roles.code', $roleCode))
            ->get();
    }

    /** @return Collection<int, User> */
    public function admins(string $tenantId): Collection
    {
        return $this->usersWithRole($tenantId, 'admin');
    }

    /** @return Collection<int, User> */
    public function studentReviewers(Student $student): Collection
    {
        $squadIds = $student->squadMemberships()->active()->pluck('squad_id');

        return CoachSquadAssignment::query()
            ->where('tenant_id', $student->tenant_id)
            ->whereIn('squad_id', $squadIds)
            ->active()
            ->with('coachProfile.employee.user')
            ->get()
            ->map(fn (CoachSquadAssignment $assignment): ?User => $assignment->coachProfile?->employee?->user)
            ->filter()
            ->merge($this->admins((string) $student->tenant_id))
            ->unique('id')
            ->values();
    }

    public function studentUser(Student $student): ?User
    {
        return $student->user;
    }

    /** @return Collection<int, User> */
    public function trainingSessionRecipients(TrainingSession $session): Collection
    {
        $session->loadMissing(['coachProfile.employee.user', 'squad']);
        $recipients = collect();

        if ($session->coachProfile?->employee?->user instanceof User) {
            $recipients->push($session->coachProfile->employee->user);
        }

        if ($session->squad_id !== null) {
            Student::query()
                ->where('tenant_id', $session->tenant_id)
                ->whereHas('squadMemberships', fn ($query) => $query->where('squad_id', $session->squad_id)->active())
                ->with('user')
                ->get()
                ->each(fn (Student $student): mixed => $recipients->push($student->user));
        }

        return $recipients->filter(fn (mixed $recipient): bool => $recipient instanceof User)->unique('id')->values();
    }

    public function notifyTrainingSessionChange(TrainingSession $session, string $action): void
    {
        $title = match ($action) {
            'cancelled' => ['id' => 'Sesi latihan dibatalkan', 'en' => 'Training session cancelled'],
            'extra' => ['id' => 'Sesi latihan tambahan', 'en' => 'Additional training session'],
            default => ['id' => 'Jadwal latihan berubah', 'en' => 'Training schedule changed'],
        };
        $message = match ($action) {
            'cancelled' => ['id' => 'Sesi latihan pada ' . $session->session_date?->toDateString() . ' dibatalkan.', 'en' => 'The training session on ' . $session->session_date?->toDateString() . ' was cancelled.'],
            'extra' => ['id' => 'Ada sesi latihan tambahan pada ' . $session->session_date?->toDateString() . '.', 'en' => 'There is an additional training session on ' . $session->session_date?->toDateString() . '.'],
            default => ['id' => 'Jadwal latihan pada ' . $session->session_date?->toDateString() . ' berubah.', 'en' => 'The training schedule on ' . $session->session_date?->toDateString() . ' has changed.'],
        };

        $this->createForUsers(
            $this->trainingSessionRecipients($session),
            'training_schedule_changed',
            $title,
            $message,
            ['training_session_id' => (string) $session->id, 'action' => $action, 'status' => $session->status],
            $session,
        );
    }

    public function delete(User $user, string $id): void
    {
        $this->ensureTenant($user);
        $notification = $this->notifications->findForUser($user, $id);

        if ($notification === null) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Notifikasi tidak ditemukan', 404);
        }

        $this->notifications->delete($notification);
    }

    public function deleteAll(User $user): int
    {
        $this->ensureTenant($user);

        return $this->notifications->deleteAllForUser($user);
    }

    private function ensureTenant(User $user): void
    {
        if ($user->tenant_id === null) {
            throw new ApiException('FORBIDDEN_ROLE', 'Akun belum terhubung ke SSB', 403);
        }
    }
}
