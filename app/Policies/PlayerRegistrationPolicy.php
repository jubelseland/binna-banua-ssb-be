<?php

namespace App\Policies;

use App\Models\PlayerRegistration;
use App\Models\User;

class PlayerRegistrationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin') || $user->hasPermission('staff.registration.view');
    }

    public function view(User $user, PlayerRegistration $registration): bool
    {
        return $registration->tenant_id === $user->tenant_id && $this->viewAny($user);
    }

    public function updateStatus(User $user, PlayerRegistration $registration): bool
    {
        return $this->view($user, $registration)
            && ($user->hasRole('admin') || $user->hasPermission('staff.registration.review'));
    }

    public function verifyDocument(User $user, PlayerRegistration $registration): bool
    {
        return $this->view($user, $registration)
            && ($user->hasRole('admin') || $user->hasPermission('staff.registration.document.verify'));
    }

    public function convert(User $user, PlayerRegistration $registration): bool
    {
        return $this->view($user, $registration)
            && ($user->hasRole('admin') || $user->hasPermission('staff.registration.convert'));
    }
}
