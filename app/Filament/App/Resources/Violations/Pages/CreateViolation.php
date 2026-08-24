<?php

namespace App\Filament\App\Resources\Violations\Pages;

use App\Filament\App\Resources\Violations\ViolationResource;
use App\Models\User;
use App\Services\ViolationService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateViolation extends CreateRecord
{
    protected static string $resource = ViolationResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        /** @var User $user */
        $user = auth()->user();

        return app(ViolationService::class)->create($user, $data);
    }
}
