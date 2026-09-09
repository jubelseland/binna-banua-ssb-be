<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use App\Identity\ApiAccess;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiAccess
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            throw new ApiException(
                errorCode: 'UNAUTHENTICATED',
                message: 'Anda belum login atau token tidak valid',
                status: 401,
            );
        }

        if (! $user->is_active) {
            throw new ApiException(
                errorCode: 'FORBIDDEN_ROLE',
                message: 'Akun tidak aktif',
                status: 403,
            );
        }

        ApiAccess::assert($user, $request->is('api/v1/pwa/employee', 'api/v1/pwa/employee/*'));

        return $next($request);
    }
}
