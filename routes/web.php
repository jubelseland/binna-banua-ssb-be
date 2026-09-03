<?php

use App\Http\Controllers\EmployeeExportController;
use App\Http\Controllers\EmployeeImportTemplateController;
use App\Http\Controllers\StudentExportController;
use App\Http\Controllers\StudentImportTemplateController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'landing')->name('home');

Route::redirect('login-redirect', 'login')->name('login');

Route::middleware('auth')
    ->get('app/students/import-template', StudentImportTemplateController::class)
    ->name('students.import-template');

Route::middleware('auth')->group(function (): void {
    Route::get('app/students/export', StudentExportController::class)->name('students.export');
    Route::get('app/employees/import-template', EmployeeImportTemplateController::class)->name('employees.import-template');
    Route::get('app/employees/export', EmployeeExportController::class)->name('employees.export');
});
