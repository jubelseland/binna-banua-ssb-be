<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AttendanceIndexRequest;
use App\Http\Requests\Api\V1\BulkAttendanceRequest;
use App\Http\Requests\Api\V1\ScheduleIndexRequest;
use App\Http\Requests\Api\V1\StoreScheduleRequest;
use App\Http\Requests\Api\V1\UpdateScheduleRequest;
use App\Http\Resources\AttendanceResource;
use App\Http\Resources\ScheduleResource;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\ScheduleService;
use Illuminate\Http\JsonResponse;

class ScheduleController extends Controller
{
    use ApiResponse;

    public function __construct(
        private ScheduleService $scheduleService,
        private AttendanceService $attendanceService,
    ) {}

    public function index(ScheduleIndexRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $schedules = $this->scheduleService->paginate($user, $request->validated());

        return $this->success(
            data: ScheduleResource::collection($schedules)->resolve(),
            message: 'Data jadwal berhasil diambil',
            meta: [
                'current_page' => $schedules->currentPage(),
                'per_page' => $schedules->perPage(),
                'total' => $schedules->total(),
                'last_page' => $schedules->lastPage(),
            ],
            links: [
                'first' => $schedules->url(1),
                'last' => $schedules->url($schedules->lastPage()),
                'prev' => $schedules->previousPageUrl(),
                'next' => $schedules->nextPageUrl(),
            ],
        );
    }

    public function store(StoreScheduleRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $schedule = $this->scheduleService->create($user, $request->validated());

        return $this->success(
            data: new ScheduleResource($schedule),
            message: 'Jadwal berhasil dibuat',
            status: 201,
        );
    }

    public function update(UpdateScheduleRequest $request, string $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $schedule = $this->scheduleService->update($user, $id, $request->validated());

        return $this->success(
            data: new ScheduleResource($schedule),
            message: 'Jadwal berhasil diperbarui',
        );
    }

    public function attendances(AttendanceIndexRequest $request, string $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $attendances = $this->attendanceService->paginateForSchedule($user, $id, $request->validated());

        return $this->success(
            data: AttendanceResource::collection($attendances)->resolve(),
            message: 'Data absensi sesi berhasil diambil',
            meta: [
                'current_page' => $attendances->currentPage(),
                'per_page' => $attendances->perPage(),
                'total' => $attendances->total(),
                'last_page' => $attendances->lastPage(),
            ],
            links: [
                'first' => $attendances->url(1),
                'last' => $attendances->url($attendances->lastPage()),
                'prev' => $attendances->previousPageUrl(),
                'next' => $attendances->nextPageUrl(),
            ],
        );
    }

    public function storeAttendances(BulkAttendanceRequest $request, string $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $attendances = $this->attendanceService->recordBulk($user, $id, $request->validated('attendances'));

        return $this->success(
            data: AttendanceResource::collection($attendances),
            message: 'Absensi berhasil dicatat',
        );
    }
}
