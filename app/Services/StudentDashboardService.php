<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\Contracts\StudentDashboardRepositoryInterface;
use Illuminate\Support\Facades\Cache;

class StudentDashboardService
{
    public function __construct(
        private StudentService $students,
        private StudentDashboardRepositoryInterface $dashboard,
        private NotificationService $notifications,
        private DeviceSessionService $deviceSessions,
    ) {}

    /**
     * @return array{
     *     student_id:string,
     *     status:string,
     *     join_date:string|null,
     *     attendance:array{total:int, hadir:int, izin:int, sakit:int, alpa:int, attendance_rate:float},
     *     assessments:array{total:int, average_score:float|null, latest_score:int|null},
     *     tournaments:array{participations_count:int, results_count:int, wins_count:int, draws_count:int, losses_count:int},
     *     notifications:array{unread_count:int},
     *     devices:array{active_count:int},
     *     generated_at:string,
     * }
     */
    public function summary(User $user): array
    {
        $student = $this->students->profile($user);
        $cacheKey = sprintf('student-dashboard:%s:%s', $user->tenant_id, $student->getKey());

        /** @var array{student_id:string, status:string, join_date:string|null, attendance:array{total:int, hadir:int, izin:int, sakit:int, alpa:int, attendance_rate:float}, assessments:array{total:int, average_score:float|null, latest_score:int|null}, tournaments:array{participations_count:int, results_count:int, wins_count:int, draws_count:int, losses_count:int}, notifications:array{unread_count:int}, devices:array{active_count:int}, generated_at:string} $summary */
        $summary = Cache::remember($cacheKey, now()->addSeconds(30), function () use ($user, $student): array {
            return [
                'student_id' => (string) $student->getKey(),
                'status' => (string) $student->status,
                'join_date' => $student->join_date?->format('Y-m-d'),
                'attendance' => $this->dashboard->attendanceSummary($user, $student),
                'assessments' => $this->dashboard->assessmentSummary($user, $student),
                'tournaments' => $this->dashboard->tournamentSummary($user, $student),
                'notifications' => [
                    'unread_count' => $this->notifications->unreadCount($user),
                ],
                'devices' => [
                    'active_count' => $this->deviceSessions->listActive($user)->count(),
                ],
                'generated_at' => now()->toIso8601String(),
            ];
        });

        return $summary;
    }
}
