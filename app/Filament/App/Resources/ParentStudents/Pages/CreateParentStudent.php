<?php

namespace App\Filament\App\Resources\ParentStudents\Pages;

use App\Filament\App\Resources\ParentStudents\ParentStudentResource;
use App\Models\User;
use App\Services\ParentStudentService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateParentStudent extends CreateRecord
{
    protected static string $resource = ParentStudentResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        /** @var User $user */
        $user = auth()->user();

        return app(ParentStudentService::class)->create($user, $data);
    }
}
