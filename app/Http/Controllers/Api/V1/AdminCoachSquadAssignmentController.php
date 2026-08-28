<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreCoachSquadAssignmentRequest;
use App\Http\Resources\CoachSquadAssignmentResource;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use App\Services\SquadMembershipService;
use Illuminate\Http\JsonResponse;

class AdminCoachSquadAssignmentController extends Controller
{
    use ApiResponse;

    public function __construct(private SquadMembershipService $memberships) {}

    public function store(StoreCoachSquadAssignmentRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(
            new CoachSquadAssignmentResource($this->memberships->assignCoach($user, $request->validated())),
            'Pelatih berhasil ditugaskan pada squad',
            201,
        );
    }
}
