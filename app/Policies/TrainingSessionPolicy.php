<?php

namespace App\Policies;

use App\Models\TrainingSession;
use App\Models\User;

class TrainingSessionPolicy
{
    public function view(User $user, TrainingSession $session): bool
    {
        if ($user->tenant_id === null || $user->tenant_id !== $session->tenant_id) {
            return false;
        }

        return $user->hasRole('admin')
            || $user->hasPermission('staff.schedule.view')
            || $user->hasPermission('coach.schedule.view')
            || $user->hasPermission('student.schedule.view');
    }
}
