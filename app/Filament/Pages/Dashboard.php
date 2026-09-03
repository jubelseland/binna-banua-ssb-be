<?php

namespace App\Filament\Pages;

use App\Filament\App\Widgets\SsbOperationsSnapshot;
use App\Models\User;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Widgets\AccountWidget;

class Dashboard extends BaseDashboard
{
    protected static string $routePath = '/dashboard';

    protected static ?int $navigationSort = -2;

    protected static ?string $title = 'Dashboard';

    protected ?string $heading = 'Ringkasan operasional';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('admin') || $user->hasPermission('dashboard.view'));
    }

    /** @return array<class-string> */
    public function getWidgets(): array
    {
        return [
            AccountWidget::class,
            SsbOperationsSnapshot::class,
        ];
    }
}
