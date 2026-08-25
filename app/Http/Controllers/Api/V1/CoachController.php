<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CoachIndexRequest;
use App\Http\Requests\Api\V1\StoreCoachRequest;
use App\Http\Requests\Api\V1\UpdateCoachRequest;
use App\Http\Resources\CoachResource;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use App\Services\CoachService;
use Illuminate\Http\JsonResponse;

class CoachController extends Controller
{
    use ApiResponse;

    public function __construct(
        private CoachService $coachService,
    ) {}

    public function index(CoachIndexRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $coaches = $this->coachService->paginate($user, $request->validated());

        return $this->success(
            data: CoachResource::collection($coaches)->resolve(),
            message: 'Data pelatih berhasil diambil',
            meta: [
                'current_page' => $coaches->currentPage(),
                'per_page' => $coaches->perPage(),
                'total' => $coaches->total(),
                'last_page' => $coaches->lastPage(),
            ],
            links: [
                'first' => $coaches->url(1),
                'last' => $coaches->url($coaches->lastPage()),
                'prev' => $coaches->previousPageUrl(),
                'next' => $coaches->nextPageUrl(),
            ],
        );
    }

    public function store(StoreCoachRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $coach = $this->coachService->create($user, $request->validated());

        return $this->success(
            data: new CoachResource($coach),
            message: 'Pelatih berhasil ditambahkan',
            status: 201,
        );
    }

    public function update(UpdateCoachRequest $request, string $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $coach = $this->coachService->update($user, $id, $request->validated());

        return $this->success(
            data: new CoachResource($coach),
            message: 'Data pelatih berhasil diperbarui',
        );
    }
}
