<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StaffScheduleIndexRequest;
use App\Http\Resources\TrainingSessionResource;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use App\Services\TrainingScheduleQueryService;
use Illuminate\Http\JsonResponse;

class StaffScheduleController extends Controller
{
    use ApiResponse;

    public function __construct(private TrainingScheduleQueryService $schedules) {}

    public function index(StaffScheduleIndexRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $sessions = $this->schedules->forStaff($user, $request->validated());

        return $this->success(
            TrainingSessionResource::collection($sessions)->resolve(),
            'Jadwal staff berhasil diambil',
            meta: [
                'current_page' => $sessions->currentPage(),
                'per_page' => $sessions->perPage(),
                'total' => $sessions->total(),
                'last_page' => $sessions->lastPage(),
            ],
        );
    }
}
