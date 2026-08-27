<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ForgotPasswordRequest;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Http\Requests\Api\V1\ResetPasswordRequest;
use App\Http\Requests\Api\V1\StoreFcmTokenRequest;
use App\Http\Resources\AuthSessionResource;
use App\Http\Resources\DeviceSessionResource;
use App\Http\Traits\ApiResponse;
use App\Models\DeviceSession;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    use ApiResponse;

    public function __construct(
        private AuthService $authService,
    ) {}

    public function login(LoginRequest $request): JsonResponse
    {
        /** @var array{email: string, password: string, device_name: string, platform?: string|null} $credentials */
        $credentials = $request->validated();
        $result = $this->authService->login($credentials);

        return $this->success(
            data: (new AuthSessionResource(
                $result['user'],
                $result['device_session'],
                $result['token'],
            ))->resolve(),
            message: 'Login berhasil',
        );
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $token = $this->authService->sendPasswordResetLink(
            $request->string('email')->toString(),
        );

        return $this->success(
            data: $token === null ? null : ['token' => $token],
            message: 'Token reset password dibuat untuk penggunaan lokal',
        );
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $this->authService->resetPassword($request->validated());

        return $this->success(
            data: null,
            message: 'Password berhasil direset',
        );
    }

    public function logout(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authService->logout($user, $request->bearerToken());

        return $this->success(data: null, message: 'Logout berhasil');
    }

    public function logoutAllDevices(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authService->logoutAllDevices($user);

        return $this->success(data: null, message: 'Logout dari semua perangkat berhasil');
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $result = $this->authService->me($user, $request->bearerToken());

        return $this->success(
            data: (new AuthSessionResource(
                $result['user'],
                $result['device_session'],
            ))->resolve(),
            message: 'Profil berhasil diambil',
        );
    }

    public function revokeDevice(Request $request, string $device): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authService->revokeDevice($user, $device);

        return $this->success(data: null, message: 'Sesi perangkat berhasil dicabut');
    }

    public function devices(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $result = $this->authService->devices($user, $request->bearerToken());

        return $this->success(
            data: $result['sessions']
                ->map(fn (DeviceSession $session): array => (new DeviceSessionResource(
                    $session,
                    $result['current_token_id'],
                ))->resolve())
                ->values()
                ->all(),
            message: 'Daftar perangkat berhasil diambil',
        );
    }

    public function storeFcmToken(StoreFcmTokenRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $session = $this->authService->registerFcmToken(
            $user,
            $request->string('fcm_token')->toString(),
            $request->bearerToken(),
        );

        return $this->success(
            data: (new DeviceSessionResource($session, (string) $session->token_id))->resolve(),
            message: 'Token FCM berhasil disimpan',
        );
    }

    public function destroyFcmToken(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authService->clearFcmToken($user, $request->bearerToken());

        return $this->success(data: null, message: 'Token FCM berhasil dihapus');
    }
}
