<?php

namespace App\Identity;

use App\Exceptions\ApiException;
use App\Models\User;

final class ApiAccess
{
    public static function assert(User $user): void
    {
        $roleNames = $user->roleNames();

        if (in_array('orang_tua', $roleNames, true) && ! self::hasApiRole($roleNames)) {
            throw new ApiException(
                errorCode: 'FORBIDDEN_ROLE',
                message: 'Akun orang tua tidak dapat digunakan. Gunakan akun siswa',
                status: 403,
            );
        }

        if (in_array('admin', $roleNames, true) && ! self::hasApiRole($roleNames)) {
            throw new ApiException(
                errorCode: 'FORBIDDEN_ROLE',
                message: 'Akun admin hanya dapat digunakan di panel web, bukan PWA',
                status: 403,
            );
        }

        if (! $user->canAccessApi()) {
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
    private static function hasApiRole(array $roleNames): bool
    {
        foreach ($roleNames as $roleName) {
            if (IdentityCatalog::canAccessApi($roleName)) {
                return true;
            }
        }

        return false;
    }
}
