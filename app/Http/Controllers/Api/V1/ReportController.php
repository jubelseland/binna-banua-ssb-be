<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AttendanceExportRequest;
use App\Models\User;
use App\Services\AttendanceReportService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private AttendanceReportService $reportService) {}

    public function exportAttendance(AttendanceExportRequest $request): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->reportService->exportCsv($user, $request->validated());
    }
}
