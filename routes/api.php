<?php

use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    require base_path('routes/api/public.php');
    require base_path('routes/api/platform.php');
    require base_path('routes/api/auth.php');
    require base_path('routes/api/pwa/shared.php');
    require base_path('routes/api/pwa/student.php');
    require base_path('routes/api/pwa/coach.php');
    require base_path('routes/api/pwa/employee.php');
    require base_path('routes/api/admin.php');
});
