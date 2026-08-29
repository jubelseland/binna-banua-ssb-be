<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\TrainingSessionResource;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use App\Services\TrainingScheduleQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TrainingSessionController extends Controller
{
    use ApiResponse;

    public function __construct(private TrainingScheduleQueryService $schedules) {}

    public function show(Request $request, string $session): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(
            new TrainingSessionResource($this->schedules->show($user, $session)),
            'Sesi latihan berhasil diambil',
        );
    }
}
