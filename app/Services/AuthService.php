<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Identity\ApiAccess;
use App\Models\DeviceSession;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthService
{
    public function __construct(
        private UserRepositoryInterface $users,
        private DeviceSessionService $deviceSessions,
    ) {}

    /**
     * @param  array{email: string, password: string, device_name: string, platform?: string|null}  $credentials
     * @return array{token: string, user: User, device_session: DeviceSession}
     */
    public function login(array $credentials): array
    {
        $user = $this->users->findByEmail($credentials['email']);

        if ($user === null || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Email atau password salah'],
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

        ApiAccess::assert($user);

        $newToken = $user->createToken($credentials['device_name']);
        $tokenId = (string) $newToken->accessToken->id;

        $session = $this->deviceSessions->start(
            $user,
            $tokenId,
            $credentials['device_name'],
            $credentials['platform'] ?? null,
        );

        $user = $this->users->update($user, ['last_login_at' => now()]);
        $user = $this->users->loadAuthContext($user);

        return [
            'token' => $newToken->plainTextToken,
            'user' => $user,
            'device_session' => $session,
        ];
    }

    /**
     * @return array{user: User, device_session: DeviceSession|null}
     */
    public function me(User $user, ?string $bearerToken = null): array
    {
        $user = $this->users->loadAuthContext($user);

        return [
            'user' => $user,
            'device_session' => $this->deviceSessions->findActiveByTokenId($user, $this->tokenIdFromBearer($user, $bearerToken)),
        ];
    }

    public function logout(User $user, ?string $bearerToken = null): void
    {
        $this->deviceSessions->logoutCurrent($user, $this->tokenIdFromBearer($user, $bearerToken));
    }

    public function logoutAllDevices(User $user): void
    {
        $this->deviceSessions->logoutAll($user);
    }

    public function revokeDevice(User $user, string $deviceId): void
    {
        $this->deviceSessions->revokeForUser($user, $deviceId);
    }

    /**
     * @return array{sessions: Collection<int, DeviceSession>, current_token_id: string|null}
     */
    public function devices(User $user, ?string $bearerToken = null): array
    {
        return [
            'sessions' => $this->deviceSessions->listActive($user),
            'current_token_id' => $this->tokenIdFromBearer($user, $bearerToken),
        ];
    }

    public function registerFcmToken(User $user, string $fcmToken, ?string $bearerToken = null): DeviceSession
    {
        $session = $this->deviceSessions->requireCurrent(
            $user,
            $this->tokenIdFromBearer($user, $bearerToken),
        );

        return $this->deviceSessions->registerFcmToken($session, $fcmToken);
    }

    public function clearFcmToken(User $user, ?string $bearerToken = null): void
    {
        $session = $this->deviceSessions->requireCurrent(
            $user,
            $this->tokenIdFromBearer($user, $bearerToken),
        );

        $this->deviceSessions->clearFcmToken($session);
    }

    public function sendPasswordResetLink(string $email): ?string
    {
        $resetToken = null;
        $status = Password::broker()->sendResetLink(
            ['email' => $email],
            function (User $user, string $token) use (&$resetToken): string {
                $resetToken = $token;

                return Password::RESET_LINK_SENT;
            },
        );

        if ($status === Password::RESET_THROTTLED) {
            throw new ApiException(
                errorCode: 'RATE_LIMITED',
                message: 'Permintaan reset password terlalu sering',
                status: 429,
            );
        }

        return $resetToken;
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    public function resetPassword(array $credentials): void
    {
        $status = Password::broker()->reset(
            $credentials,
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                $this->deviceSessions->logoutAll($user);
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw new ApiException(
                errorCode: 'VALIDATION_ERROR',
                message: 'Token reset password tidak valid atau sudah kedaluwarsa',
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
}
