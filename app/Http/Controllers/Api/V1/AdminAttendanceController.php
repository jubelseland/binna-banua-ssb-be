<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AdminTrainingAttendanceIndexRequest;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use App\Services\StudentAttendanceService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminAttendanceController extends Controller
{
    use ApiResponse;

    public function __construct(private StudentAttendanceService $attendance) {}

    public function summary(AdminTrainingAttendanceIndexRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $summary = $this->attendance->adminSummary($user, $request->validated());

        return $this->success(
            $summary['counts'],
            'Rekap absensi berhasil diambil',
            meta: [
                'from' => $summary['from'],
                'to' => $summary['to'],
            ],
        );
    }

    public function export(AdminTrainingAttendanceIndexRequest $request): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->attendance->exportCsv($user, $request->validated());
    }
}
