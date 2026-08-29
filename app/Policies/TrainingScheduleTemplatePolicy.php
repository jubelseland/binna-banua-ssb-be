<?php

namespace App\Policies;

use App\Models\User;

class TrainingScheduleTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin')
            || $user->hasPermission('staff.schedule.view')
            || $user->hasPermission('staff.schedule.manage');
    }

    public function manage(User $user): bool
    {
        return $user->hasRole('admin') || $user->hasPermission('staff.schedule.manage');
    }
}
