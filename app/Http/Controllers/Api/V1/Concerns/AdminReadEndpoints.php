<?php

namespace App\Http\Controllers\Api\V1\Concerns;

use App\Models\EmployeeLeaveRequest;
use App\Models\HealthPartner;
use App\Models\Injury;
use App\Models\PlayerAchievement;
use App\Models\StudentLeaveRequest;
use App\Models\TrainingPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

trait AdminReadEndpoints
{
    public function adminStudentLeaves(Request $request): JsonResponse
    {
        $user = $this->admin($request, 'student_leave.view');
        $query = StudentLeaveRequest::query()->where('tenant_id', $user->tenant_id)->with('student');

        return $this->success($this->paginateOrGet($query, $request));
    }

    public function adminEmployeeLeaves(Request $request): JsonResponse
    {
        $user = $this->admin($request, 'employee_leave.view');
        $query = EmployeeLeaveRequest::query()->where('tenant_id', $user->tenant_id)->with('employee');

        return $this->success($this->paginateOrGet($query, $request));
    }

    public function adminAchievements(Request $request): JsonResponse
    {
        $user = $this->admin($request, 'achievement.view');
        $query = PlayerAchievement::query()->where('tenant_id', $user->tenant_id)->with('student', 'achievementType');

        return $this->success($this->paginateOrGet($query, $request));
    }

    public function adminInjuries(Request $request): JsonResponse
    {
        $user = $this->admin($request, 'injury.view');

        return $this->success($this->paginateOrGet(Injury::query()->where('tenant_id', $user->tenant_id)->with('student', 'referrals'), $request));
    }

    public function adminHealthPartners(Request $request): JsonResponse
    {
        $user = $this->admin($request, 'health_partner.view');

        return $this->success($this->paginateOrGet(HealthPartner::query()->where('tenant_id', $user->tenant_id), $request));
    }

    public function adminTrainingPeriods(Request $request): JsonResponse
    {
        $user = $this->admin($request, 'training_period.view');

        return $this->success($this->paginateOrGet(TrainingPeriod::query()->where('tenant_id', $user->tenant_id), $request));
    }
}
