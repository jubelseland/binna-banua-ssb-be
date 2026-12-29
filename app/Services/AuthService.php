<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Exceptions\OneTimeCodeThrottledException;
use App\Identity\ApiAccess;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthService
{
    public function __construct(
        private UserRepositoryInterface $users,
        private PasswordRecoveryService $passwordRecovery,
        private ActorContextResolver $actorContexts,
    ) {}

    /**
     * @param  array{login: string, password: string, active_actor?: string|null}  $credentials
     * @return array{token: string, user: User}
     */
    public function login(array $credentials): array
    {
        $user = $this->users->findByLogin($credentials['login']);

        if ($user === null || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'login' => ['Email, NISN, atau password salah'],
            ]);
        }

        if (! $user->is_active) {
            throw new ApiException(
                errorCode: 'FORBIDDEN_ROLE',
                message: 'Akun tidak aktif',
                status: 403,
            );
        }

        if ($user->tenant_id === null) {
            throw new ApiException(
                errorCode: 'FORBIDDEN_ROLE',
                message: 'Akun belum terhubung ke SSB',
                status: 403,
            );
        }

        return $this->issueApiToken($user, $credentials['active_actor'] ?? null);
    }

    /** @return array{token: string, user: User} */
    public function loginWithPasskey(User $user, ?string $activeActor = null): array
    {
        if (! $user->is_active || $user->tenant_id === null) {
            throw new ApiException(
                errorCode: 'FORBIDDEN_ROLE',
                message: 'Akun tidak aktif atau belum terhubung ke SSB',
                status: 403,
            );
        }

        return $this->issueApiToken($user, $activeActor);
    }

    /** @return array{user: User} */
    public function me(User $user): array
    {
        $user = $this->users->loadAuthContext($user);

        return [
            'user' => $user,
        ];
    }

    public function logout(User $user, ?string $bearerToken = null): void
    {
        $tokenId = $this->tokenIdFromBearer($user, $bearerToken);

        if ($tokenId !== null) {
            $user->tokens()->whereKey($tokenId)->delete();
        }
    }

    /**
     * Emails a reset code when the address belongs to an SSB account. The response never says which.
     */
    public function sendPasswordResetCode(string $email): void
    {
        try {
            $this->passwordRecovery->sendCode($email);
        } catch (OneTimeCodeThrottledException $exception) {
            throw new ApiException(
                errorCode: 'RATE_LIMITED',
                message: $exception->userMessage(),
                status: 429,
                errors: ['retry_after_seconds' => $exception->retryAfterSeconds],
            );
        }
    }

    /**
     * @param  array{email: string, otp: string, password: string}  $credentials
     */
    public function resetPassword(array $credentials): void
    {
        $reset = $this->passwordRecovery->reset(
            $credentials['email'],
            $credentials['otp'],
            $credentials['password'],
        );

        if (! $reset) {
            throw new ApiException(
                errorCode: 'VALIDATION_ERROR',
                message: 'Kode verifikasi salah atau sudah kedaluwarsa. Minta kode baru bila perlu.',
                status: 422,
            );
        }
    }

    private function tokenIdFromBearer(User $user, ?string $bearerToken): ?string
    {
        if (! is_string($bearerToken) || $bearerToken === '') {
            return null;
        }

        $accessToken = PersonalAccessToken::findToken($bearerToken);

        if ($accessToken === null || (string) $accessToken->tokenable_id !== (string) $user->id) {
            return null;
        }

        return (string) $accessToken->id;
    }

    /**
     * The requested actor is checked before the token exists, so a rejected login leaves no token behind.
     *
     * @return array{token: string, user: User}
     */
    private function issueApiToken(User $user, ?string $activeActor): array
    {
        ApiAccess::assert($user, true);

        if ($activeActor !== null && ! in_array($activeActor, $this->actorContexts->contexts($user), true)) {
            throw new ApiException('INVALID_ACTOR_CONTEXT', 'Actor context tidak dimiliki user', 422);
        }

        $newToken = $user->createToken('api-token');
        $user = $this->users->update($user, ['last_login_at' => now()]);
        $user = $this->users->loadAuthContext($user);

        return [
            'token' => $newToken->plainTextToken,
            'user' => $user,
        ];
    }
}
