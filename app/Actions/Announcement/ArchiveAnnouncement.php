<?php

namespace App\Actions\Announcement;

use App\Exceptions\ApiException;
use App\Models\Announcement;
use App\Models\User;

final class ArchiveAnnouncement
{
    public function __invoke(Announcement $announcement, User $user): Announcement
    {
        if ($user->tenant_id === null
            || (string) $announcement->tenant_id !== (string) $user->tenant_id
            || (! $user->hasRole('admin') && ! $user->hasPermission('announcement.archive'))) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin mengarsipkan announcement', 403);
        }

        $announcement->update(['status' => 'archived']);

        return $announcement->refresh();
    }
}
