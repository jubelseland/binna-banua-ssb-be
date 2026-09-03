<?php

namespace App\Filament\App\Resources\EmployeeAttendances\Pages;

use App\Filament\App\Resources\EmployeeAttendances\EmployeeAttendanceResource;
use App\Filament\App\Resources\Pages\ManageTenantRecords;

class ManageEmployeeAttendances extends ManageTenantRecords
{
    protected static string $resource = EmployeeAttendanceResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
