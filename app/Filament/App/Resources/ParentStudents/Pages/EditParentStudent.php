<?php

namespace App\Filament\App\Resources\ParentStudents\Pages;

use App\Filament\App\Resources\ParentStudents\ParentStudentResource;
use App\Models\User;
use App\Services\ParentStudentService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditParentStudent extends EditRecord
{
    protected static string $resource = ParentStudentResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var User $user */
        $user = auth()->user();

        return app(ParentStudentService::class)->update($user, (string) $record->getKey(), $data);
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
