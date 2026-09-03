<?php

namespace App\Filament\App\Resources\Injuries\Pages;

use App\Filament\App\Resources\Injuries\InjuryResource;
use App\Filament\App\Resources\Pages\ManageTenantRecords;
use App\Models\User;
use App\Services\InjuryService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class ManageInjuries extends ManageTenantRecords
{
    protected static string $resource = InjuryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createInjury')
                ->label('Catat Cedera')
                ->schema(InjuryResource::formComponents())
                ->visible(fn (): bool => InjuryResource::canCreate())
                ->action(function (array $data): void {
                    $user = auth()->user();
                    abort_unless($user instanceof User, 403);
                    app(InjuryService::class)->create($user, $data);
                    Notification::make()->success()->title('Cedera berhasil dicatat')->send();
                }),
        ];
    }
}
