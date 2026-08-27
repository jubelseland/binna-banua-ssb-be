<?php

namespace App\Http\Resources;

use App\Models\DeviceSession;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class AuthSessionResource extends JsonResource
{
    public function __construct(
        User $resource,
        private readonly ?DeviceSession $deviceSession = null,
        private readonly ?string $token = null,
    ) {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $payload = [
            'user' => [
                'id' => (string) $this->id,
                'tenant_id' => $this->tenant_id === null ? null : (string) $this->tenant_id,
                'name' => $this->name,
                'email' => $this->email,
                'phone' => $this->phone,
                'avatar_url' => $this->avatar_url,
                'is_active' => $this->is_active,
                'last_login_at' => $this->last_login_at?->toIso8601String(),
            ],
            'roles' => $this->roleNames(),
            'permissions' => $this->permissionNames(),
            'profiles' => [
                'student' => $this->student === null
                    ? null
                    : (new StudentResource($this->student))->resolve(),
                'employee' => null,
                'coach' => $this->coach === null
                    ? null
                    : (new CoachResource($this->coach))->resolve(),
            ],
            'device_session' => $this->deviceSession === null
                ? null
                : (new DeviceSessionResource(
                    $this->deviceSession,
                    (string) $this->deviceSession->token_id,
                ))->resolve(),
        ];

        if ($this->token !== null) {
            $payload = ['token' => $this->token] + $payload;
        }

        return $payload;
    }
}
