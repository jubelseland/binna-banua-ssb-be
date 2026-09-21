<?php

namespace App\Http\Controllers\Api\V1\Concerns;

use App\Models\UserPushToken;
use App\Queries\PwaHomeQuery;
use App\Services\PushRegistrationService;
use App\Support\TenantLogoStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

trait SharedPwaEndpoints
{
    public function ssbProfile(Request $request): JsonResponse
    {
        $user = $this->user($request);
        $this->tenant($user);
        $tenant = $user->tenant()->firstOrFail();

        return $this->success([
            'name' => $tenant->name,
            'image' => TenantLogoStorage::url($tenant->logo_path),
        ]);
    }

    public function banners(Request $request): JsonResponse
    {
        $user = $this->user($request);

        $this->tenant($user);

        return $this->success(app(PwaHomeQuery::class)->bannersFor($user));
    }

    public function banner(Request $request, string $banner): JsonResponse
    {
        $user = $this->user($request);
        $this->tenant($user);
        $data = app(PwaHomeQuery::class)->bannerFor($user, $banner);

        if ($data === null) {
            throw $this->notFound('Banner tidak ditemukan');
        }

        return $this->success($data, 'Detail banner berhasil diambil');
    }

    public function markPushToken(Request $request): JsonResponse
    {
        $user = $this->pwaUser($request);
        $data = $request->validate([
            'token' => ['nullable', 'string', 'max:500', 'required_without:fid'],
            'fid' => ['nullable', 'string', 'max:500', 'required_without:token'],
            'platform' => ['required', 'string', 'max:20'],
        ]);
        $registrations = app(PushRegistrationService::class);
        $token = isset($data['fid'])
            ? $registrations->registerFirebaseInstallation($user, $data['fid'], $data['platform'], UserPushToken::CLIENT_PWA)
            : $registrations->register($user, $data['token'], $data['platform'], UserPushToken::CLIENT_PWA);

        return $this->success($token->toArray());
    }

    public function removePushToken(Request $request, string $token): JsonResponse
    {
        $user = $this->pwaUser($request);
        app(PushRegistrationService::class)->deactivateByIdentifier($user, $token, UserPushToken::CLIENT_PWA);

        return $this->success(null, 'Push token dinonaktifkan');
    }
}
