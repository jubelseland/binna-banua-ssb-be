<?php

namespace App\Filament\App\Resources\Coaches\Pages;

use App\Filament\App\Resources\Coaches\CoachResource;
use App\Filament\App\Resources\Pages\ManageTenantRecords;
use App\Models\User;
use App\Services\CoachProfileService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class ManageCoaches extends ManageTenantRecords
{
    protected static string $resource = CoachResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createCoach')
                ->label('Tambah Coach')
                ->schema(CoachResource::coachFormComponents())
                ->visible(fn (): bool => CoachResource::canCreate())
                ->action(function (array $data): void {
                    $user = auth()->user();
                    abort_unless($user instanceof User, 403);
                    app(CoachProfileService::class)->create($user, $data);
                    Notification::make()->success()->title('Coach dibuat')->send();
                }),
        ];
    }
}
