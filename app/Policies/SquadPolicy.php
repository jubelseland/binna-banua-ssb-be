<?php

namespace App\Policies;

use App\Models\Squad;
use App\Models\User;

class SquadPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin')
            || $user->hasPermission('staff.squad.view')
            || $user->hasPermission('coach.squad.view')
            || $user->hasPermission('student.squad.view');
    }

    public function view(User $user, Squad $squad): bool
    {
        if ($user->tenant_id === null || $user->tenant_id !== $squad->tenant_id) {
            return false;
        }

        return $this->viewAny($user);
    }

    public function viewPlayers(User $user, Squad $squad): bool
    {
        if ($user->tenant_id === null || $user->tenant_id !== $squad->tenant_id) {
            return false;
        }

        return $user->hasRole('admin')
            || $user->hasPermission('staff.squad.view')
            || $user->hasPermission('coach.squad.view');
    }

    public function manage(User $user): bool
    {
        return $user->hasRole('admin') || $user->hasPermission('staff.squad.manage');
    }

    public function promote(User $user): bool
    {
        return $user->hasRole('admin') || $user->hasPermission('staff.promotion.manage');
    }
}
