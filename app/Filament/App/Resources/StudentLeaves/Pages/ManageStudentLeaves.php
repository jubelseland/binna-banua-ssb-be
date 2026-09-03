<?php

namespace App\Filament\App\Resources\StudentLeaves\Pages;

use App\Filament\App\Resources\Pages\ManageTenantRecords;
use App\Filament\App\Resources\StudentLeaves\StudentLeaveResource;

class ManageStudentLeaves extends ManageTenantRecords
{
    protected static string $resource = StudentLeaveResource::class;
}
