<?php

namespace App\Filament\App\Resources\PlayerAchievements\Pages;

use App\Filament\App\Resources\Pages\ManageTenantRecords;
use App\Filament\App\Resources\PlayerAchievements\PlayerAchievementResource;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

class ManagePlayerAchievements extends ManageTenantRecords
{
    protected static string $resource = PlayerAchievementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportAchievements')
                ->label('Export Excel')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->url(fn (): string => route('player-achievements.export'), shouldOpenInNewTab: true)
                ->visible(fn (): bool => PlayerAchievementResource::canViewAny()),
            ...parent::getHeaderActions(),
        ];
    }
}
