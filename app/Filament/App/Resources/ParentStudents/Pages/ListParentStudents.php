<?php

namespace App\Filament\App\Resources\ParentStudents\Pages;

use App\Filament\App\Resources\ParentStudents\ParentStudentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListParentStudents extends ListRecords
{
    protected static string $resource = ParentStudentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
