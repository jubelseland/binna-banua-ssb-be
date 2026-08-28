<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AgeGroupIndexRequest;
use App\Http\Resources\AgeGroupResource;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use App\Services\SquadService;
use Illuminate\Http\JsonResponse;

class AgeGroupController extends Controller
{
    use ApiResponse;

    public function __construct(private SquadService $squads) {}

    public function index(AgeGroupIndexRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $ageGroups = $this->squads->paginateAgeGroups($user, $request->validated());

        return $this->success(
            AgeGroupResource::collection($ageGroups)->resolve(),
            'Data kelompok usia berhasil diambil',
            meta: [
                'current_page' => $ageGroups->currentPage(),
                'per_page' => $ageGroups->perPage(),
                'total' => $ageGroups->total(),
                'last_page' => $ageGroups->lastPage(),
            ],
        );
    }
}
