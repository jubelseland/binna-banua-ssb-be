<?php

namespace App\Policies;

use App\Models\StudentAttendanceEntry;
use App\Models\User;

class StudentAttendanceEntryPolicy
{
    public function viewOwn(User $user): bool
    {
        return $user->hasRole('admin') || $user->hasPermission('student.attendance.view');
    }

    public function record(User $user): bool
    {
        return $user->hasRole('admin')
            || $user->hasPermission('coach.attendance.record')
            || $user->hasPermission('staff.attendance.manage');
    }

    public function update(User $user, StudentAttendanceEntry $entry): bool
    {
        if ($user->tenant_id === null || (string) $user->tenant_id !== (string) $entry->tenant_id) {
            return false;
        }

        return $this->record($user);
    }

    public function viewSummary(User $user): bool
    {
        return $user->hasRole('admin')
            || $user->hasPermission('staff.attendance.view')
            || $user->hasPermission('staff.attendance.manage');
    }
}
