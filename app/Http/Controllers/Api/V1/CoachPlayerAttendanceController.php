<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreTrainingAttendanceManualRequest;
use App\Http\Requests\Api\V1\StoreTrainingAttendanceScanRequest;
use App\Http\Requests\Api\V1\UpdateTrainingAttendanceRequest;
use App\Http\Resources\CoachAttendanceSessionResource;
use App\Http\Resources\StudentAttendanceEntryResource;
use App\Http\Resources\TrainingSessionResource;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use App\Services\StudentAttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CoachPlayerAttendanceController extends Controller
{
    use ApiResponse;

    public function __construct(private StudentAttendanceService $attendance) {}

    public function today(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(
            CoachAttendanceSessionResource::collection($this->attendance->coachToday($user))->resolve(),
            'Sesi latihan hari ini berhasil diambil',
        );
    }

    public function roster(Request $request, string $session): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $bundle = $this->attendance->roster($user, $session);

        return $this->success(
            [
                'session' => (new TrainingSessionResource($bundle['session']))->resolve(),
                'roster' => $bundle['roster']->map(fn (array $row): array => [
                    'student' => $row['student'] === null ? null : [
                        'id' => (string) $row['student']->id,
                        'name' => $row['student']->name,
                        'player_number' => $row['student']->player_number,
                    ],
                    'attendance' => $row['attendance'] === null
                        ? null
                        : (new StudentAttendanceEntryResource($row['attendance']))->resolve(),
                ])->values()->all(),
            ],
            'Roster sesi berhasil diambil',
        );
    }

    public function scan(StoreTrainingAttendanceScanRequest $request, string $session): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $entry = $this->attendance->scan($user, $session, $request->validated());

        return $this->success(
            new StudentAttendanceEntryResource($entry),
            $entry->wasRecentlyCreated ? 'Absensi scan berhasil dicatat' : 'Absensi scan sudah tercatat sebelumnya',
            $entry->wasRecentlyCreated ? 201 : 200,
        );
    }

    public function manual(StoreTrainingAttendanceManualRequest $request, string $session): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(
            new StudentAttendanceEntryResource($this->attendance->manual($user, $session, $request->validated())),
            'Absensi manual berhasil dicatat',
            201,
        );
    }

    public function update(UpdateTrainingAttendanceRequest $request, string $attendance): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(
            new StudentAttendanceEntryResource($this->attendance->correct($user, $attendance, $request->validated())),
            'Absensi berhasil dikoreksi',
        );
    }
}
