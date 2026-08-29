<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CalendarEventIndexRequest;
use App\Http\Requests\Api\V1\StoreCalendarEventRequest;
use App\Http\Requests\Api\V1\UpdateCalendarEventRequest;
use App\Http\Resources\CalendarEventResource;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use App\Services\CalendarEventService;
use Illuminate\Http\JsonResponse;

class CalendarEventController extends Controller
{
    use ApiResponse;

    public function __construct(private CalendarEventService $events) {}

    public function index(CalendarEventIndexRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(
            CalendarEventResource::collection($this->events->list($user, $request->validated()))->resolve(),
            'Event kalender berhasil diambil',
        );
    }

    public function store(StoreCalendarEventRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(
            new CalendarEventResource($this->events->create($user, $request->validated())),
            'Event kalender berhasil dibuat',
            201,
        );
    }

    public function update(UpdateCalendarEventRequest $request, string $event): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(
            new CalendarEventResource($this->events->update($user, $event, $request->validated())),
            'Event kalender berhasil diperbarui',
        );
    }
}
