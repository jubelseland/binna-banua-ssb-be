<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\ScheduleController;
use App\Http\Controllers\Api\V1\SkillAssessmentController;
use App\Http\Controllers\Api\V1\StudentController;
use App\Http\Controllers\Api\V1\TournamentController;
use App\Http\Controllers\Api\V1\ViolationController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:api-login');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/me', [AuthController::class, 'me']);

        Route::get('/students', [StudentController::class, 'index']);
        Route::post('/students', [StudentController::class, 'store']);
        Route::get('/students/{id}', [StudentController::class, 'show']);
        Route::put('/students/{id}', [StudentController::class, 'update']);
        Route::delete('/students/{id}', [StudentController::class, 'destroy']);
        Route::get('/students/{id}/attendances', [StudentController::class, 'attendances']);
        Route::get('/students/{id}/skill-assessments', [StudentController::class, 'skillAssessments']);
        Route::get('/students/{id}/tournament-results', [StudentController::class, 'tournamentResults']);

        Route::get('/schedules', [ScheduleController::class, 'index']);
        Route::post('/schedules', [ScheduleController::class, 'store']);
        Route::put('/schedules/{id}', [ScheduleController::class, 'update']);
        Route::get('/schedules/{id}/attendances', [ScheduleController::class, 'attendances']);
        Route::post('/schedules/{id}/attendances/bulk', [ScheduleController::class, 'storeAttendances']);

        Route::get('/skill-assessments', [SkillAssessmentController::class, 'index']);
        Route::post('/skill-assessments', [SkillAssessmentController::class, 'store']);
        Route::put('/skill-assessments/{id}', [SkillAssessmentController::class, 'update']);

        Route::get('/violations', [ViolationController::class, 'index']);
        Route::post('/violations', [ViolationController::class, 'store']);
        Route::put('/violations/{id}', [ViolationController::class, 'update']);

        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::patch('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);

        Route::get('/reports/attendance/export', [ReportController::class, 'exportAttendance']);

        Route::get('/tournaments', [TournamentController::class, 'index']);
        Route::post('/tournaments', [TournamentController::class, 'store']);
        Route::post('/tournaments/{id}/participants', [TournamentController::class, 'storeParticipant']);
        Route::get('/tournaments/{id}/results', [TournamentController::class, 'results']);
        Route::post('/tournaments/{id}/results', [TournamentController::class, 'storeResult']);
    });
});
