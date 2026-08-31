<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\PlatformUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PlatformAuthController extends Controller
{
    use ApiResponse;

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $user = PlatformUser::query()->where('email', $data['email'])->first();
        if ($user === null || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => ['Email atau password salah']]);
        }
        if (! $user->is_active) {
            return $this->error('Akun tidak aktif', 'FORBIDDEN_ROLE', 403);
        }
        $user->update(['last_login_at' => now()]);

        return $this->success(['token' => $user->createToken('platform-api-token')->plainTextToken, 'user' => $user->makeHidden('password')->toArray()], 'Login platform berhasil');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $this->platformUser($request);

        return $this->success($user->makeHidden('password')->toArray(), 'Profil platform berhasil diambil');
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $this->platformUser($request);
        $user->currentAccessToken()?->delete();

        return $this->success(null, 'Logout platform berhasil');
    }

    private function platformUser(Request $request): PlatformUser
    {
        $user = $request->user();

        if (! $user instanceof PlatformUser) {
            throw new ApiException('FORBIDDEN_ROLE', 'Endpoint ini hanya untuk akun platform', 403);
        }

        return $user;
    }
}
