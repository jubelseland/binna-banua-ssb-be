<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\EmployeeIndexRequest;
use App\Http\Requests\Api\V1\StoreCoachProfileRequest;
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

    public function index(EmployeeIndexRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $profiles = $this->profiles->paginate($user, $request->validated());

        return $this->success(
            CoachProfileResource::collection($profiles)->resolve(),
            'Data profil pelatih berhasil diambil',
            meta: [
                'current_page' => $profiles->currentPage(),
                'per_page' => $profiles->perPage(),
                'total' => $profiles->total(),
                'last_page' => $profiles->lastPage(),
            ],
        );
    }

    public function store(StoreCoachProfileRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(new CoachProfileResource($this->profiles->create($user, $request->validated())), 'Profil pelatih berhasil dibuat', 201);
    }

    public function show(Request $request, string $coachProfile): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(new CoachProfileResource($this->profiles->find($user, $coachProfile)), 'Profil pelatih berhasil diambil');
    }

    public function update(UpdateCoachProfileRequest $request, string $coachProfile): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(new CoachProfileResource($this->profiles->update($user, $coachProfile, $request->validated())), 'Profil pelatih berhasil diperbarui');
    }

    public function destroy(Request $request, string $coachProfile): JsonResponse
    {
        /** @var User $user */
        $this->profiles->delete($user = $request->user(), $coachProfile);

        return response()->json(null, 204);
    }
}
