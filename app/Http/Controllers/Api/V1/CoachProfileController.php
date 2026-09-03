<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UpdateCoachProfileRequest;
use App\Http\Resources\CoachProfileResource;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use App\Services\ActorContextResolver;
use App\Services\CoachProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CoachProfileController extends Controller
{
    use ApiResponse;

    public function __construct(
        private CoachProfileService $profiles,
        private ActorContextResolver $actorContextResolver,
    ) {}

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->actorContextResolver->assertActiveActor($request, $user, 'coach');

        return $this->success(new CoachProfileResource($this->profiles->profile($user)), 'Profil pelatih berhasil diambil');
    }

    public function updateMe(UpdateCoachProfileRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->actorContextResolver->assertActiveActor($request, $user, 'coach');

        return $this->success(new CoachProfileResource($this->profiles->updateForCoach($user, $request->validated())), 'Profil pelatih berhasil diperbarui');
    }
}
