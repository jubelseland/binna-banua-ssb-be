<?php

namespace App\Http\Resources;

use App\Exceptions\ApiException;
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
        private readonly ?string $token = null,
    ) {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $permissions = $this->resource->permissionNames();
        $actorContexts = [];

        if ($this->resource->student?->tenant_id === $this->resource->tenant_id) {
            $actorContexts[] = 'student';
        }

        if ($this->resource->coachProfile?->tenant_id === $this->resource->tenant_id && $this->resource->hasRole('pelatih')) {
            $actorContexts[] = 'coach';
        }

        if ($this->resource->employee?->tenant_id === $this->resource->tenant_id && $this->resource->roles()->where('roles.is_system', false)->exists()) {
            $actorContexts[] = 'employee';
        }

        $requestedActor = $request->input('active_actor');
        if ($requestedActor !== null && ! in_array($requestedActor, $actorContexts, true)) {
            throw new ApiException('INVALID_ACTOR_CONTEXT', 'Actor context tidak dimiliki user', 422);
        }

        $payload = [
            'user' => [
                'id' => (string) $this->id,
                'tenant_id' => $this->tenant_id === null ? null : (string) $this->tenant_id,
                'name' => $this->name,
                'username' => $this->username,
                'email' => $this->email,
                'is_active' => $this->is_active,
                'last_login_at' => $this->last_login_at?->toIso8601String(),
            ],
            'roles' => $this->resource->roleNames(),
            'permissions' => $permissions,
            'actor_contexts' => $actorContexts,
            'active_actor' => $requestedActor ?? (count($actorContexts) === 1 ? $actorContexts[0] : null),
            'profiles' => [
                'student' => $this->student === null
                    ? null
                    : (new StudentResource($this->student))->resolve(),
                'employee' => $this->employee === null
                    ? null
                    : (new EmployeeResource($this->employee))->resolve(),
                'coach' => $this->coachProfile === null
                    ? null
                    : (new CoachProfileResource($this->coachProfile))->resolve(),
            ],
        ];

        if ($this->token !== null) {
            $payload = ['token' => $this->token] + $payload;
        }

        return $payload;
    }
}
