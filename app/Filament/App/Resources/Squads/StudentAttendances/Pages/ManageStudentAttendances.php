<?php

namespace App\Filament\App\Resources\Squads\StudentAttendances\Pages;

use App\Filament\App\Resources\Pages\ManageTenantRecords;
use App\Filament\App\Resources\Squads\StudentAttendances\StudentAttendanceResource;
use App\Filament\App\Widgets\StudentAttendanceSummaryStats;

class ManageStudentAttendances extends ManageTenantRecords
{
    protected static string $resource = StudentAttendanceResource::class;

    /** @return array<class-string> */
    protected function getHeaderWidgets(): array
    {
        return [StudentAttendanceSummaryStats::class];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
