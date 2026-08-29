<?php

use App\Http\Controllers\Api\V1\AdminAttendanceController;
use App\Http\Controllers\Api\V1\AdminCoachSquadAssignmentController;
use App\Http\Controllers\Api\V1\AdminPlayerRegistrationController;
use App\Http\Controllers\Api\V1\AdminPromotionController;
use App\Http\Controllers\Api\V1\AdminScheduleExceptionController;
use App\Http\Controllers\Api\V1\AdminScheduleTemplateController;
use App\Http\Controllers\Api\V1\AdminSquadMembershipController;
use App\Http\Controllers\Api\V1\AdminStudentController;
use App\Http\Controllers\Api\V1\AgeGroupController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BatchController;
use App\Http\Controllers\Api\V1\CalendarEventController;
use App\Http\Controllers\Api\V1\CoachController;
use App\Http\Controllers\Api\V1\CoachPlayerAttendanceController;
use App\Http\Controllers\Api\V1\CoachProfileController;
use App\Http\Controllers\Api\V1\CoachScheduleController;
use App\Http\Controllers\Api\V1\EmployeeController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\ParentStudentController;
use App\Http\Controllers\Api\V1\PublicPlayerRegistrationController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\ScheduleController;
use App\Http\Controllers\Api\V1\SkillAssessmentController;
use App\Http\Controllers\Api\V1\SquadController;
use App\Http\Controllers\Api\V1\StaffScheduleController;
use App\Http\Controllers\Api\V1\StudentAttendanceController;
use App\Http\Controllers\Api\V1\StudentController;
use App\Http\Controllers\Api\V1\StudentGuardianController;
use App\Http\Controllers\Api\V1\StudentImportController;
use App\Http\Controllers\Api\V1\StudentProfileController;
use App\Http\Controllers\Api\V1\StudentScheduleController;
use App\Http\Controllers\Api\V1\TournamentController;
use App\Http\Controllers\Api\V1\TrainingSessionController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:api-login');
    Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:api-login');
    Route::post('/auth/reset-password', [AuthController::class, 'resetPassword']);

    Route::middleware('throttle:ppdb-public')->prefix('public/player-registrations')->group(function (): void {
        Route::post('/', [PublicPlayerRegistrationController::class, 'store']);
        Route::get('/{registration}/status', [PublicPlayerRegistrationController::class, 'status']);
        Route::post('/{registration}/documents', [PublicPlayerRegistrationController::class, 'upload']);
    });

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::middleware(['tenant', 'api-access'])->group(function (): void {
            Route::post('/auth/logout', [AuthController::class, 'logout']);
            Route::get('/auth/me', [AuthController::class, 'me']);

            Route::get('/student/me', [StudentProfileController::class, 'show']);
            Route::patch('/student/me', [StudentProfileController::class, 'update']);
            Route::patch('/student/me/password', [StudentProfileController::class, 'updatePassword']);
            Route::get('/student/dashboard', [StudentProfileController::class, 'dashboard']);
            Route::get('/student/guardians', [StudentGuardianController::class, 'index']);
            Route::patch('/student/guardians/{guardian}', [StudentGuardianController::class, 'update']);
            Route::get('/coach/me', [CoachProfileController::class, 'me']);
            Route::patch('/coach/me', [CoachProfileController::class, 'updateMe']);

            Route::get('/age-groups', [AgeGroupController::class, 'index']);
            Route::get('/squads', [SquadController::class, 'index']);
            Route::get('/squads/{squad}', [SquadController::class, 'show']);
            Route::get('/squads/{squad}/players', [SquadController::class, 'players']);
            Route::get('/student/squads', [SquadController::class, 'studentSquads']);
            Route::get('/student/schedules/today', [StudentScheduleController::class, 'today']);
            Route::get('/student/schedules/day', [StudentScheduleController::class, 'day']);
            Route::get('/student/schedules/week', [StudentScheduleController::class, 'week']);
            Route::get('/student/attendance/summary', [StudentAttendanceController::class, 'summary']);
            Route::get('/student/attendance/history', [StudentAttendanceController::class, 'history']);
            Route::get('/coach/schedules/today', [CoachScheduleController::class, 'today']);
            Route::get('/coach/schedules/day', [CoachScheduleController::class, 'day']);
            Route::get('/coach/schedules/week', [CoachScheduleController::class, 'week']);
            Route::get('/coach/training-sessions/today', [CoachPlayerAttendanceController::class, 'today']);
            Route::get('/coach/training-sessions/{session}/roster', [CoachPlayerAttendanceController::class, 'roster']);
            Route::post('/coach/training-sessions/{session}/attendance/manual', [CoachPlayerAttendanceController::class, 'manual']);
            Route::post('/coach/training-sessions/{session}/attendance/scan', [CoachPlayerAttendanceController::class, 'scan']);
            Route::patch('/coach/attendance/{attendance}', [CoachPlayerAttendanceController::class, 'update']);
            Route::get('/staff/schedules', [StaffScheduleController::class, 'index']);
            Route::get('/training-sessions/{session}', [TrainingSessionController::class, 'show']);
            Route::get('/calendar-events', [CalendarEventController::class, 'index']);
        });

        Route::middleware(['tenant', 'api-access'])->prefix('admin')->group(function (): void {
            Route::get('/students', [AdminStudentController::class, 'index']);
            Route::post('/students', [AdminStudentController::class, 'store']);
            Route::get('/students/{student}', [AdminStudentController::class, 'show']);
            Route::patch('/students/{student}', [AdminStudentController::class, 'update']);
            Route::delete('/students/{student}', [AdminStudentController::class, 'destroy']);
            Route::post('/students/import', [StudentImportController::class, 'store']);
            Route::get('/employees', [EmployeeController::class, 'index']);
            Route::post('/employees', [EmployeeController::class, 'store']);
            Route::get('/employees/{employee}', [EmployeeController::class, 'show']);
            Route::patch('/employees/{employee}', [EmployeeController::class, 'update']);
            Route::delete('/employees/{employee}', [EmployeeController::class, 'destroy']);
            Route::get('/coach-profiles', [CoachProfileController::class, 'index']);
            Route::post('/coach-profiles', [CoachProfileController::class, 'store']);
            Route::get('/coach-profiles/{coachProfile}', [CoachProfileController::class, 'show']);
            Route::patch('/coach-profiles/{coachProfile}', [CoachProfileController::class, 'update']);
            Route::delete('/coach-profiles/{coachProfile}', [CoachProfileController::class, 'destroy']);
            Route::get('/student-guardians', [StudentGuardianController::class, 'adminIndex']);
            Route::post('/student-guardians', [StudentGuardianController::class, 'store']);
            Route::patch('/student-guardians/{guardian}', [StudentGuardianController::class, 'adminUpdate']);
            Route::delete('/student-guardians/{guardian}', [StudentGuardianController::class, 'destroy']);

            Route::get('/player-registrations', [AdminPlayerRegistrationController::class, 'index']);
            Route::get('/player-registrations/{registration}', [AdminPlayerRegistrationController::class, 'show']);
            Route::patch('/player-registrations/{registration}/status', [AdminPlayerRegistrationController::class, 'updateStatus']);
            Route::patch('/player-registrations/{registration}/documents/{document}', [AdminPlayerRegistrationController::class, 'verifyDocument']);
            Route::post('/player-registrations/{registration}/convert', [AdminPlayerRegistrationController::class, 'convert']);

            Route::get('/promotions/preview', [AdminPromotionController::class, 'preview']);
            Route::post('/promotions', [AdminPromotionController::class, 'store']);
            Route::get('/squad-memberships', [AdminSquadMembershipController::class, 'index']);
            Route::post('/squad-memberships', [AdminSquadMembershipController::class, 'store']);
            Route::patch('/squad-memberships/{membership}', [AdminSquadMembershipController::class, 'update']);
            Route::post('/coach-squad-assignments', [AdminCoachSquadAssignmentController::class, 'store']);
            Route::get('/schedule-templates', [AdminScheduleTemplateController::class, 'index']);
            Route::post('/schedule-templates', [AdminScheduleTemplateController::class, 'store']);
            Route::patch('/schedule-templates/{template}', [AdminScheduleTemplateController::class, 'update']);
            Route::get('/schedule-exceptions', [AdminScheduleExceptionController::class, 'index']);
            Route::post('/schedule-exceptions', [AdminScheduleExceptionController::class, 'store']);
            Route::patch('/schedule-exceptions/{exception}', [AdminScheduleExceptionController::class, 'update']);
            Route::post('/calendar-events', [CalendarEventController::class, 'store']);
            Route::patch('/calendar-events/{event}', [CalendarEventController::class, 'update']);
            Route::get('/attendance/summary', [AdminAttendanceController::class, 'summary']);
            Route::get('/attendance/export', [AdminAttendanceController::class, 'export']);
        });

        Route::get('/students', [StudentController::class, 'index']);
        Route::post('/students', [StudentController::class, 'store']);
        Route::get('/students/{id}', [StudentController::class, 'show']);
        Route::put('/students/{id}', [StudentController::class, 'update']);
        Route::delete('/students/{id}', [StudentController::class, 'destroy']);
        Route::get('/students/{id}/attendances', [StudentController::class, 'attendances']);
        Route::get('/students/{id}/skill-assessments', [StudentController::class, 'skillAssessments']);
        Route::get('/students/{id}/tournament-results', [StudentController::class, 'tournamentResults']);

        Route::get('/parent-students', [ParentStudentController::class, 'index']);
        Route::post('/parent-students', [ParentStudentController::class, 'store']);
        Route::put('/parent-students/{id}', [ParentStudentController::class, 'update']);
        Route::delete('/parent-students/{id}', [ParentStudentController::class, 'destroy']);
        Route::post('/parent-students/{id}/send-credentials', [ParentStudentController::class, 'sendCredentials']);

        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::put('/users/{id}', [UserController::class, 'update']);
        Route::patch('/users/{id}/deactivate', [UserController::class, 'deactivate']);

        Route::get('/batches', [BatchController::class, 'index']);
        Route::post('/batches', [BatchController::class, 'store']);
        Route::put('/batches/{id}', [BatchController::class, 'update']);

        Route::get('/coaches', [CoachController::class, 'index']);
        Route::post('/coaches', [CoachController::class, 'store']);
        Route::put('/coaches/{id}', [CoachController::class, 'update']);

        Route::get('/schedules', [ScheduleController::class, 'index']);
        Route::post('/schedules', [ScheduleController::class, 'store']);
        Route::put('/schedules/{id}', [ScheduleController::class, 'update']);
        Route::get('/schedules/{id}/attendances', [ScheduleController::class, 'attendances']);
        Route::post('/schedules/{id}/attendances/bulk', [ScheduleController::class, 'storeAttendances']);

        Route::get('/skill-assessments', [SkillAssessmentController::class, 'index']);
        Route::post('/skill-assessments', [SkillAssessmentController::class, 'store']);
        Route::put('/skill-assessments/{id}', [SkillAssessmentController::class, 'update']);

        Route::middleware(['tenant', 'api-access'])->group(function (): void {
            Route::get('/notifications', [NotificationController::class, 'index']);
            Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
            Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead']);
            Route::patch('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
        });

        Route::get('/reports/attendance/export', [ReportController::class, 'exportAttendance']);

        Route::get('/tournaments', [TournamentController::class, 'index']);
        Route::post('/tournaments', [TournamentController::class, 'store']);
        Route::post('/tournaments/{id}/participants', [TournamentController::class, 'storeParticipant']);
        Route::get('/tournaments/{id}/results', [TournamentController::class, 'results']);
        Route::post('/tournaments/{id}/results', [TournamentController::class, 'storeResult']);
    });
});
