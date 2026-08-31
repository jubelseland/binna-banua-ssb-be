<?php

use App\Http\Controllers\Api\V1\PlatformAuthController;
use Illuminate\Support\Facades\Route;

Route::post('/platform/auth/login', [PlatformAuthController::class, 'login'])
    ->middleware('throttle:api-login');

Route::middleware('auth:sanctum')->prefix('platform/auth')->group(function (): void {
    Route::get('/me', [PlatformAuthController::class, 'me']);
    Route::post('/logout', [PlatformAuthController::class, 'logout']);
});
