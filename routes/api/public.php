<?php

use App\Http\Controllers\Api\V1\Public\StudentRegistrationController;
use Illuminate\Support\Facades\Route;

Route::post('/public/students/register', [StudentRegistrationController::class, 'register'])
    ->middleware('throttle:ppdb-public');
