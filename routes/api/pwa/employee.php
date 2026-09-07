<?php

use App\Http\Controllers\Api\V1\Pwa\EmployeeController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function (): void {
    Route::middleware(['tenant', 'api-access'])->prefix('pwa')->group(function (): void {
        Route::prefix('employee')->group(function (): void {
            Route::get('/me', [EmployeeController::class, 'employeeMe']);
            Route::patch('/me', [EmployeeController::class, 'updateEmployeeMe']);
            Route::patch('/me/photo', [EmployeeController::class, 'updateEmployeePhoto']);
            Route::patch('/me/password', [EmployeeController::class, 'updateEmployeePassword']);
            Route::get('/attendance/today', [EmployeeController::class, 'employeeAttendanceToday']);
            Route::get('/attendance', [EmployeeController::class, 'employeeAttendance']);
            Route::post('/attendance/check-in', [EmployeeController::class, 'employeeCheckIn']);
            Route::post('/attendance/check-out', [EmployeeController::class, 'employeeCheckOut']);
            Route::get('/leaves', [EmployeeController::class, 'employeeLeaves']);
            Route::post('/leaves', [EmployeeController::class, 'storeEmployeeLeave']);
            Route::get('/leaves/{leave}', [EmployeeController::class, 'employeeLeave']);
        });
    });
});
