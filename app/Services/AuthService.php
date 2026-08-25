<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(
        private UserRepositoryInterface $users,
    ) {}

    /**
     * @return array{token: string, user: User}
     */
    public function login(string $email, string $password): array
    {
        $user = $this->users->findByEmail($email);

        if ($user === null || ! Hash::check($password, $user->password)) {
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

        $token = $user->createToken('pwa')->plainTextToken;

        return [
            'token' => $token,
            'user' => $user,
        ];
    }

    public function logout(User $user): void
    {
        $user->tokens()->delete();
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

                $user->tokens()->delete();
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
}
