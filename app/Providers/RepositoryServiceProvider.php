<?php

namespace App\Providers;

use App\Repositories\Contracts\AttendanceRepositoryInterface;
use App\Repositories\Contracts\BatchRepositoryInterface;
use App\Repositories\Contracts\CoachProfileRepositoryInterface;
use App\Repositories\Contracts\CoachRepositoryInterface;
use App\Repositories\Contracts\DeviceSessionRepositoryInterface;
use App\Repositories\Contracts\EmployeeRepositoryInterface;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use App\Repositories\Contracts\ParentStudentRepositoryInterface;
use App\Repositories\Contracts\ScheduleRepositoryInterface;
use App\Repositories\Contracts\SkillAssessmentRepositoryInterface;
use App\Repositories\Contracts\StudentDashboardRepositoryInterface;
use App\Repositories\Contracts\StudentGuardianRepositoryInterface;
use App\Repositories\Contracts\StudentRepositoryInterface;
use App\Repositories\Contracts\TournamentParticipantRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use App\Repositories\Contracts\TournamentResultRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\Contracts\ViolationRepositoryInterface;
use App\Repositories\Eloquent\EloquentAttendanceRepository;
use App\Repositories\Eloquent\EloquentBatchRepository;
use App\Repositories\Eloquent\EloquentCoachProfileRepository;
use App\Repositories\Eloquent\EloquentCoachRepository;
use App\Repositories\Eloquent\EloquentDeviceSessionRepository;
use App\Repositories\Eloquent\EloquentEmployeeRepository;
use App\Repositories\Eloquent\EloquentNotificationRepository;
use App\Repositories\Eloquent\EloquentParentStudentRepository;
use App\Repositories\Eloquent\EloquentScheduleRepository;
use App\Repositories\Eloquent\EloquentSkillAssessmentRepository;
use App\Repositories\Eloquent\EloquentStudentDashboardRepository;
use App\Repositories\Eloquent\EloquentStudentGuardianRepository;
use App\Repositories\Eloquent\EloquentStudentRepository;
use App\Repositories\Eloquent\EloquentTournamentParticipantRepository;
use App\Repositories\Eloquent\EloquentTournamentRepository;
use App\Repositories\Eloquent\EloquentTournamentResultRepository;
use App\Repositories\Eloquent\EloquentUserRepository;
use App\Repositories\Eloquent\EloquentViolationRepository;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(EmployeeRepositoryInterface::class, EloquentEmployeeRepository::class);
        $this->app->bind(CoachProfileRepositoryInterface::class, EloquentCoachProfileRepository::class);
        $this->app->bind(StudentGuardianRepositoryInterface::class, EloquentStudentGuardianRepository::class);
        $this->app->bind(StudentDashboardRepositoryInterface::class, EloquentStudentDashboardRepository::class);

        $this->app->bind(
            BatchRepositoryInterface::class,
            EloquentBatchRepository::class,
        );

        $this->app->bind(
            CoachRepositoryInterface::class,
            EloquentCoachRepository::class,
        );

        $this->app->bind(
            AttendanceRepositoryInterface::class,
            EloquentAttendanceRepository::class,
        );

        $this->app->bind(
            ScheduleRepositoryInterface::class,
            EloquentScheduleRepository::class,
        );

        $this->app->bind(
            StudentRepositoryInterface::class,
            EloquentStudentRepository::class,
        );

        $this->app->bind(
            SkillAssessmentRepositoryInterface::class,
            EloquentSkillAssessmentRepository::class,
        );

        $this->app->bind(
            ViolationRepositoryInterface::class,
            EloquentViolationRepository::class,
        );

        $this->app->bind(
            TournamentRepositoryInterface::class,
            EloquentTournamentRepository::class,
        );

        $this->app->bind(
            TournamentParticipantRepositoryInterface::class,
            EloquentTournamentParticipantRepository::class,
        );

        $this->app->bind(
            TournamentResultRepositoryInterface::class,
            EloquentTournamentResultRepository::class,
        );

        $this->app->bind(
            NotificationRepositoryInterface::class,
            EloquentNotificationRepository::class,
        );

        $this->app->bind(
            ParentStudentRepositoryInterface::class,
            EloquentParentStudentRepository::class,
        );

        $this->app->bind(
            UserRepositoryInterface::class,
            EloquentUserRepository::class,
        );

        $this->app->bind(
            DeviceSessionRepositoryInterface::class,
            EloquentDeviceSessionRepository::class,
        );
    }
}
