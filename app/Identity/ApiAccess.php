<?php

namespace App\Identity;

use App\Exceptions\ApiException;
use App\Models\User;

final class ApiAccess
{
    public static function assert(User $user): void
    {
        $roleNames = $user->roleNames();

        if (in_array('admin', $roleNames, true)) {
            throw new ApiException(
                errorCode: 'FORBIDDEN_ROLE',
                message: 'Akun admin hanya digunakan di Web Tenant',
                status: 403,
            );
        }

        if (! self::hasApiRole($user, $roleNames)) {
            throw new ApiException(
                errorCode: 'FORBIDDEN_ROLE',
                message: 'Anda tidak memiliki akses ke aplikasi PWA',
                status: 403,
            );
        }
    }

    /**
     * @param  list<string>  $roleNames
     */
    private static function hasApiRole(User $user, array $roleNames): bool
    {
        foreach ($roleNames as $roleName) {
            if (in_array($roleName, ['pelatih', 'siswa'], true)) {
                return true;
            }
        }

        return $user->employee !== null
            && $user->roles()->where('roles.is_system', false)->exists();
    }
}
