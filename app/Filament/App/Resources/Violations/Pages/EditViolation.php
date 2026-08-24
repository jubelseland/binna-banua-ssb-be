<?php

namespace App\Filament\App\Resources\Violations\Pages;

use App\Filament\App\Resources\Violations\ViolationResource;
use App\Models\User;
use App\Models\Violation;
use App\Services\ViolationService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditViolation extends EditRecord
{
    protected static string $resource = ViolationResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var User $user */
        $user = auth()->user();
        /** @var Violation $record */
        $attributes = array_intersect_key($data, array_flip(['action_taken', 'status']));

        return app(ViolationService::class)->update($user, (string) $record->getKey(), $attributes);
    }
}
