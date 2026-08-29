<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CoachScheduleIndexRequest;
use App\Http\Resources\CalendarEventResource;
use App\Http\Resources\TrainingSessionResource;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use App\Services\TrainingScheduleQueryService;
use Illuminate\Http\JsonResponse;

class CoachScheduleController extends Controller
{
    use ApiResponse;

    public function __construct(private TrainingScheduleQueryService $schedules) {}

    public function today(CoachScheduleIndexRequest $request): JsonResponse
    {
        return $this->respond($request, []);
    }

    public function day(CoachScheduleIndexRequest $request): JsonResponse
    {
        return $this->respond($request, ['date' => $request->validated('date')]);
    }

    public function week(CoachScheduleIndexRequest $request): JsonResponse
    {
        return $this->respond($request, ['scope' => 'week']);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function respond(CoachScheduleIndexRequest $request, array $filters): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $bundle = $this->schedules->forCoach($user, array_filter($filters, fn (mixed $value): bool => $value !== null));

        return $this->success(
            [
                'sessions' => TrainingSessionResource::collection($bundle['sessions'])->resolve(),
                'calendar_events' => CalendarEventResource::collection($bundle['calendar_events'])->resolve(),
            ],
            'Jadwal pelatih berhasil diambil',
            meta: [
                'from' => $bundle['from'],
                'to' => $bundle['to'],
                'timezone' => $bundle['timezone'],
            ],
        );
    }
}
