<?php

namespace App\Filament\App\Widgets;

use App\Models\User;
use App\Queries\TenantDashboardQuery;
use Filament\Widgets\Widget;

class SsbOperationsSnapshot extends Widget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 5;

    protected int | string | array $columnSpan = 'full';

    protected string $view = 'filament.app.widgets.ssb-operations-snapshot';

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return app(TenantDashboardQuery::class)->for(new User);
        }

        return app(TenantDashboardQuery::class)->for($user);
    }
}
