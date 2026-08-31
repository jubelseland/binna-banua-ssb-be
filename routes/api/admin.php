<?php

use App\Http\Controllers\Api\V1\Admin\WorkflowController;
use App\Http\Controllers\Api\V1\AdminCoachSquadAssignmentController;
use App\Http\Controllers\Api\V1\AdminScheduleTemplateController;
use App\Http\Controllers\Api\V1\AdminSquadMembershipController;
use App\Http\Controllers\Api\V1\CalendarEventController;
use App\Http\Controllers\Api\V1\CoachProfileController;
use App\Http\Controllers\Api\V1\EmployeeController;
use App\Http\Controllers\Api\V1\StudentGuardianController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function (): void {
    Route::middleware('tenant')->prefix('admin')->group(function (): void {
        Route::post('/students/{student}/accept', [WorkflowController::class, 'adminAcceptStudent'])->middleware('permission:student.registration.accept');
        Route::post('/students/{student}/reject', [WorkflowController::class, 'adminRejectStudent'])->middleware('permission:student.registration.reject');
        Route::get('/student-leaves', [WorkflowController::class, 'adminStudentLeaves'])->middleware('permission:student_leave.view');
        Route::post('/student-leaves/{leave}/{action}', [WorkflowController::class, 'adminReviewStudentLeave'])->whereIn('action', ['approve', 'reject']);
        Route::get('/employee-leaves', [WorkflowController::class, 'adminEmployeeLeaves'])->middleware('permission:employee_leave.view');
        Route::post('/employee-leaves/{leave}/{action}', [WorkflowController::class, 'adminReviewEmployeeLeave'])->whereIn('action', ['approve', 'reject']);
        Route::post('/marketplace/orders/{order}/complete', [WorkflowController::class, 'adminCompleteMarketplaceOrder'])->middleware('permission:marketplace.order.complete');
        Route::post('/reports', [WorkflowController::class, 'adminCreateReport'])->middleware('permission:report.create');
        Route::get('/achievements', [WorkflowController::class, 'adminAchievements'])->middleware('permission:achievement.view');
        Route::post('/achievements', [WorkflowController::class, 'adminStoreAchievement'])->middleware('permission:achievement.create');
        Route::get('/injuries', [WorkflowController::class, 'adminInjuries'])->middleware('permission:injury.view');
        Route::post('/injuries', [WorkflowController::class, 'adminStoreInjury'])->middleware('permission:injury.create');
        Route::get('/health-partners', [WorkflowController::class, 'adminHealthPartners'])->middleware('permission:health_partner.view');
        Route::post('/health-partners', [WorkflowController::class, 'adminStoreHealthPartner'])->middleware('permission:health_partner.manage');
        Route::post('/finance/bills', [WorkflowController::class, 'adminStoreFinanceBill'])->middleware('permission:finance_bill.create');
        Route::post('/finance/payment-attempts/{attempt}/settle', [WorkflowController::class, 'adminSettleFinancePayment'])->middleware('permission:finance_payment.record');
        Route::post('/announcements', [WorkflowController::class, 'adminStoreAnnouncement'])->middleware('permission:announcement.create');
        Route::post('/announcements/{announcement}/publish', [WorkflowController::class, 'adminPublishAnnouncement'])->middleware('permission:announcement.publish');
        Route::get('/training-periods', [WorkflowController::class, 'adminTrainingPeriods'])->middleware('permission:training_period.view');
        Route::post('/training-periods', [WorkflowController::class, 'adminStoreTrainingPeriod'])->middleware('permission:training_period.create');
        Route::patch('/training-periods/{period}', [WorkflowController::class, 'adminUpdateTrainingPeriod'])->middleware('permission:training_period.update');
        Route::get('/employees', [EmployeeController::class, 'index'])->middleware('permission:employee.view');
        Route::post('/employees', [EmployeeController::class, 'store'])->middleware('permission:employee.create');
        Route::get('/employees/{employee}', [EmployeeController::class, 'show'])->middleware('permission:employee.view');
        Route::patch('/employees/{employee}', [EmployeeController::class, 'update'])->middleware('permission:employee.update');
        Route::get('/coach-profiles', [CoachProfileController::class, 'index'])->middleware('permission:coach.view');
        Route::post('/coach-profiles', [CoachProfileController::class, 'store'])->middleware('permission:coach.create');
        Route::get('/coach-profiles/{coachProfile}', [CoachProfileController::class, 'show'])->middleware('permission:coach.view');
        Route::patch('/coach-profiles/{coachProfile}', [CoachProfileController::class, 'update'])->middleware('permission:coach.update');
        Route::get('/student-guardians', [StudentGuardianController::class, 'adminIndex'])->middleware('permission:student.guardian.manage');
        Route::post('/student-guardians', [StudentGuardianController::class, 'store'])->middleware('permission:student.guardian.manage');
        Route::patch('/student-guardians/{guardian}', [StudentGuardianController::class, 'adminUpdate'])->middleware('permission:student.guardian.manage');
        Route::delete('/student-guardians/{guardian}', [StudentGuardianController::class, 'destroy'])->middleware('permission:student.guardian.manage');
        Route::get('/squad-memberships', [AdminSquadMembershipController::class, 'index'])->middleware('permission:squad.view');
        Route::post('/squad-memberships', [AdminSquadMembershipController::class, 'store'])->middleware('permission:squad.student.assign');
        Route::patch('/squad-memberships/{membership}', [AdminSquadMembershipController::class, 'update'])->middleware('permission:squad.student.end_membership');
        Route::post('/coach-squad-assignments', [AdminCoachSquadAssignmentController::class, 'store'])->middleware('permission:squad.coach.assign');
        Route::get('/schedule-templates', [AdminScheduleTemplateController::class, 'index'])->middleware('permission:schedule.view');
        Route::post('/schedule-templates', [AdminScheduleTemplateController::class, 'store'])->middleware('permission:schedule.create');
        Route::patch('/schedule-templates/{template}', [AdminScheduleTemplateController::class, 'update'])->middleware('permission:schedule.update');
        Route::post('/calendar-events', [CalendarEventController::class, 'store'])->middleware('permission:calendar.create');
        Route::patch('/calendar-events/{event}', [CalendarEventController::class, 'update'])->middleware('permission:calendar.update');
    });
});
