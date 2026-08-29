<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StudentTrainingAttendanceIndexRequest;
use App\Http\Resources\StudentAttendanceEntryResource;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use App\Services\StudentAttendanceService;
use Illuminate\Http\JsonResponse;

class StudentAttendanceController extends Controller
{
    use ApiResponse;

    public function __construct(private StudentAttendanceService $attendance) {}

    public function summary(StudentTrainingAttendanceIndexRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $summary = $this->attendance->studentSummary($user, $request->validated());

        return $this->success(
            $summary['counts'],
            'Rekap absensi siswa berhasil diambil',
            meta: [
                'from' => $summary['from'],
                'to' => $summary['to'],
            ],
        );
    }

    public function history(StudentTrainingAttendanceIndexRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $entries = $this->attendance->studentHistory($user, $request->validated());

        return $this->success(
            StudentAttendanceEntryResource::collection($entries)->resolve(),
            'Riwayat absensi siswa berhasil diambil',
            meta: [
                'current_page' => $entries->currentPage(),
                'per_page' => $entries->perPage(),
                'total' => $entries->total(),
                'last_page' => $entries->lastPage(),
            ],
        );
    }
}
