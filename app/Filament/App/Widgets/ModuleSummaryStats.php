<?php

namespace App\Filament\App\Widgets;

use App\Models\User;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

abstract class ModuleSummaryStats extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected int | string | array $columnSpan = 'full';

    protected function tenantId(): ?string
    {
        $user = auth()->user();

        return $user instanceof User ? $user->tenant_id : null;
    }

    protected function countValue(int $value): string
    {
        return number_format($value, 0, ',', '.');
    }

    protected function percentValue(int $numerator, int $denominator): string
    {
        if ($denominator === 0) {
            return '-';
        }

        return number_format(($numerator / $denominator) * 100, 1, ',', '.') . '%';
    }

    protected function stat(
        string $label,
        string $value,
        string $description,
        Heroicon $icon,
        string $color,
    ): Stat {
        $stat = Stat::make($label, $value)
            ->description($description)
            ->icon($icon)
            ->color($color);

        return $stat;
    }
}
