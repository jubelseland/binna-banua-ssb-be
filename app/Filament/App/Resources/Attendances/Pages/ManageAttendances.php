<?php

namespace App\Filament\App\Resources\Attendances\Pages;

use App\Filament\App\Resources\Attendances\AttendanceResource;
use Filament\Resources\Pages\ManageRecords;

class ManageAttendances extends ManageRecords
{
    protected static string $resource = AttendanceResource::class;
}
