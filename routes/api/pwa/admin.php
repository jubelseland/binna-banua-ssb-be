<?php

use App\Http\Controllers\Api\V1\Pwa\AdminController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'tenant', 'api-access', 'role:admin'])->prefix('pwa/admin')->group(function (): void {
    Route::post('/sessions', [AdminController::class, 'createAdminSession']);
    Route::get('/sessions', [AdminController::class, 'adminSessions']);
    Route::get('/sessions/filters', [AdminController::class, 'adminSessionFilters']);
    Route::get('/sessions/{session}', [AdminController::class, 'adminSession']);
    Route::patch('/sessions/{session}', [AdminController::class, 'updateAdminSession']);
    Route::patch('/sessions/{session}/reschedule', [AdminController::class, 'rescheduleAdminSession']);
    Route::post('/sessions/{session}/attendance/open', [AdminController::class, 'openAdminAttendance']);
    Route::get('/sessions/{session}/attendance/qr', [AdminController::class, 'adminAttendanceQr']);
    Route::get('/sessions/{session}/attendance/qr/download', [AdminController::class, 'downloadAdminAttendanceQr']);
    Route::get('/sessions/{session}/attendance', [AdminController::class, 'adminStudentAttendance']);
    Route::patch('/sessions/{session}/attendance/{student}', [AdminController::class, 'updateAdminStudentAttendance']);
    Route::post('/sessions/{session}/attendance/close', [AdminController::class, 'closeAdminAttendance']);
    Route::post('/sessions/{session}/complete', [AdminController::class, 'completeAdminSession']);
    Route::post('/sessions/{session}/cancel', [AdminController::class, 'cancelAdminSession']);
    Route::get('/injuries', [AdminController::class, 'adminInjuries']);
    Route::get('/injuries/{injury}', [AdminController::class, 'adminInjury']);
    Route::post('/injuries/{injury}/approve', [AdminController::class, 'approveAdminInjury']);
    Route::post('/injuries/{injury}/reject', [AdminController::class, 'rejectAdminInjury']);
});
