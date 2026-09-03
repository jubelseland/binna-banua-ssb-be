<?php

namespace App\Filament\App\Resources\EmployeeAttendances\Pages;

use App\Filament\App\Resources\EmployeeAttendances\EmployeeAttendanceResource;
use App\Filament\App\Resources\Pages\ManageTenantRecords;
use App\Filament\App\Widgets\EmployeeAttendanceSummaryStats;

class ManageEmployeeAttendances extends ManageTenantRecords
{
    protected static string $resource = EmployeeAttendanceResource::class;

    /** @return array<class-string> */
    protected function getHeaderWidgets(): array
    {
        return [EmployeeAttendanceSummaryStats::class];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
