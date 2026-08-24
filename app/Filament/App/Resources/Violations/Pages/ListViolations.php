<?php

namespace App\Filament\App\Resources\Violations\Pages;

use App\Filament\App\Resources\Violations\ViolationResource;
use App\Models\User;
use App\Models\Violation;
use App\Services\ViolationService;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ListViolations extends ManageRecords
{
    protected static string $resource = ViolationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->modalHeading('Catat pelanggaran')
                ->modalWidth('4xl')
                ->using(function (array $data): Violation {
                    /** @var User $user */
                    $user = auth()->user();

                    return app(ViolationService::class)->create($user, $data);
                }),
        ];
    }
}
