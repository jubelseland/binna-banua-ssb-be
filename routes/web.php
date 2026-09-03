<?php

use App\Http\Controllers\EmployeeExportController;
use App\Http\Controllers\EmployeeImportTemplateController;
use App\Http\Controllers\GlobalSquadStudentImportTemplateController;
use App\Http\Controllers\SquadStudentExportController;
use App\Http\Controllers\SquadStudentImportTemplateController;
use App\Http\Controllers\SquadsStudentExportController;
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
    Route::get('app/teams/students/import-template', GlobalSquadStudentImportTemplateController::class)->name('teams.students.global-import-template');
    Route::get('app/teams/students/export', SquadsStudentExportController::class)->name('teams.students.export-all');
    Route::get('app/teams/{squad}/students/import-template', SquadStudentImportTemplateController::class)->name('teams.students.import-template');
    Route::get('app/teams/{squad}/students/export', SquadStudentExportController::class)->name('teams.students.export');
});
