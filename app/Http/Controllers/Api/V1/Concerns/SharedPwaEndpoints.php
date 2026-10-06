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
                'email' => $tenant->email,
                'province' => $tenant->main_province,
                'city' => $tenant->main_city,
                'district' => $tenant->main_district,
                'postal_code' => $tenant->main_postal_code,
            ],
            'contact' => [
                'phone' => $tenant->phone,
            ],
        ]);
    }

    public function adminContacts(Request $request): JsonResponse
    {
        $user = $this->user($request);
        $this->tenant($user);
        $tenant = $user->tenant()->firstOrFail();
        $contacts = collect($tenant->admin_contacts ?? []);

        if (filled($tenant->phone) && ! $contacts->contains(fn (array $contact): bool => ($contact['number'] ?? null) === $tenant->phone)) {
            $contacts->push([
                'name' => 'Telepon Akademi',
                'number' => $tenant->phone,
            ]);
        }

        $contacts = $contacts->map(fn (array $contact): array => [
            'name' => $contact['name'] ?? null,
            'number' => $contact['number'] ?? null,
        ]);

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
