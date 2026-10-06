<?php

namespace App\Http\Controllers\Api\V1\Concerns;

use App\Models\UserPushToken;
use App\Queries\PwaHomeQuery;
use App\Services\PushRegistrationService;
use App\Support\TenantLogoStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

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
            'academy' => [
                'id' => $tenant->academy_code,
                'is_verified' => $tenant->is_verified,
                'owner_name' => $tenant->owner_name,
                'founded_at' => $tenant->founded_at?->format('Y-m-d'),
                'short_name' => $tenant->short_name,
                'official_nickname' => $tenant->official_nickname,
                'description' => $tenant->description,
            ],
            'address' => [
                'full' => $tenant->main_address,
                'province' => $tenant->main_province,
                'city' => $tenant->main_city,
                'district' => $tenant->main_district,
                'postal_code' => $tenant->main_postal_code,
            ],
            'homebase' => [
                'name' => $tenant->homebase_name,
                'address' => $tenant->homebase_address,
                'description' => $tenant->homebase_description,
                'quality' => $tenant->homebase_quality,
                'map_url' => $tenant->homebase_map_url,
            ],
        ]);
    }

    public function adminContacts(Request $request): JsonResponse
    {
        $user = $this->user($request);
        $this->tenant($user);
        $tenant = $user->tenant()->firstOrFail();
        $contacts = collect($tenant->admin_contacts ?? []);

        foreach ([
            ['label' => 'Email Resmi Akademi', 'type' => 'email', 'value' => $tenant->email, 'channel' => 'copy'],
            ['label' => 'Telepon Akademi', 'type' => 'phone', 'value' => $tenant->phone, 'channel' => 'copy'],
        ] as $legacyContact) {
            if (filled($legacyContact['value']) && ! $contacts->contains(fn (array $contact): bool => ($contact['type'] ?? null) === $legacyContact['type'] && ($contact['value'] ?? null) === $legacyContact['value'])) {
                $contacts->push($legacyContact);
            }
        }

        return $this->success($contacts->values()->all());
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
            'token' => ['nullable', 'string', 'max:500', 'required_without:fid', Rule::prohibitedIf($request->filled('fid'))],
            'fid' => ['nullable', 'string', 'max:500', 'required_without:token', Rule::prohibitedIf($request->filled('token'))],
            'platform' => ['required', 'string', Rule::in(['web', 'android', 'ios'])],
        ]);
        $registrations = app(PushRegistrationService::class);
        $registration = isset($data['fid'])
            ? $registrations->registerFirebaseInstallation($user, $data['fid'], $data['platform'], UserPushToken::CLIENT_PWA)
            : $registrations->register($user, $data['token'], $data['platform'], UserPushToken::CLIENT_PWA);

        return $this->success($registration->toArray());
    }

    public function removePushToken(Request $request, string $registration): JsonResponse
    {
        $user = $this->pwaUser($request);
        app(PushRegistrationService::class)->deactivateByIdentifier($user, $registration, UserPushToken::CLIENT_PWA);

        return $this->success(null, 'Push registration dinonaktifkan');
    }
}
