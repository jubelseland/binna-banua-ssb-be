<?php

namespace App\Filament\App\Widgets;

use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Builder;

abstract class ModuleSummaryStats extends Widget
{
    protected static bool $isLazy = false;

    protected int | string | array $columnSpan = 'full';

    protected string $view = 'filament.app.widgets.module-summary-stats';

    public string $summaryPeriod = 'this_month';

    public ?string $summaryDateFrom = null;

    public ?string $summaryDateUntil = null;

    /** @return array{cards: list<array{label: mixed, value: mixed, description: mixed, tone: string, icon: mixed}>, periodFilterEnabled: bool, summaryPeriod: string, summaryDateFrom: ?string, summaryDateUntil: ?string, activePeriodLabel: string} */
    protected function getViewData(): array
    {
        return [
            'cards' => array_map(
                fn (Stat $stat): array => [
                    'label' => $stat->getLabel(),
                    'value' => $stat->getValue(),
                    'description' => $stat->getDescription(),
                    'tone' => $this->resolveTone($stat->getColor()),
                    'icon' => $stat->getIcon(),
                ],
                $this->getStats(),
            ),
            'periodFilterEnabled' => $this->periodFilterEnabled(),
            'summaryPeriod' => $this->summaryPeriod,
            'summaryDateFrom' => $this->summaryDateFrom,
            'summaryDateUntil' => $this->summaryDateUntil,
            'activePeriodLabel' => $this->activePeriodLabel(),
        ];
    }

    protected function periodFilterEnabled(): bool
    {
        return false;
    }

    /** @return array{from: ?string, until: ?string} */
    protected function summaryPeriodRange(): array
    {
        $today = CarbonImmutable::today();

        return match ($this->summaryPeriod) {
            'today' => ['from' => $today->toDateString(), 'until' => $today->toDateString()],
            'this_week' => ['from' => $today->startOfWeek()->toDateString(), 'until' => $today->endOfWeek()->toDateString()],
            'this_month' => ['from' => $today->startOfMonth()->toDateString(), 'until' => $today->endOfMonth()->toDateString()],
            'last_four_months' => ['from' => $today->startOfMonth()->subMonths(3)->toDateString(), 'until' => $today->toDateString()],
            'this_year' => ['from' => $today->startOfYear()->toDateString(), 'until' => $today->toDateString()],
            'custom' => [
                'from' => $this->validDate($this->summaryDateFrom),
                'until' => $this->validDate($this->summaryDateUntil),
            ],
            default => ['from' => null, 'until' => null],
        };
    }

    protected function applySummaryPeriod(Builder $query, string $dateColumn): Builder
    {
        $range = $this->summaryPeriodRange();

        return $query
            ->when($range['from'] !== null, fn (Builder $query): Builder => $query->whereDate($dateColumn, '>=', $range['from']))
            ->when($range['until'] !== null, fn (Builder $query): Builder => $query->whereDate($dateColumn, '<=', $range['until']));
    }

    protected function activePeriodLabel(): string
    {
        $periodLabel = match ($this->summaryPeriod) {
            'today' => 'Hari ini',
            'this_week' => 'Minggu ini',
            'this_month' => 'Bulan ini',
            'last_four_months' => '4 bulan ini',
            'this_year' => 'Tahun ini',
            'custom' => null,
            default => 'Semua periode',
        };

        if ($periodLabel !== null) {
            return $periodLabel;
        }

        $range = $this->summaryPeriodRange();

        if ($range['from'] !== null && $range['until'] !== null) {
            return CarbonImmutable::parse($range['from'])->format('d/m/Y') . ' - ' . CarbonImmutable::parse($range['until'])->format('d/m/Y');
        }

        if ($range['from'] !== null) {
            return 'Mulai ' . CarbonImmutable::parse($range['from'])->format('d/m/Y');
        }

        if ($range['until'] !== null) {
            return 'Sampai ' . CarbonImmutable::parse($range['until'])->format('d/m/Y');
        }

        return 'Pilih rentang tanggal';
    }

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

    /** @return array<int, Stat> */
    protected function getStats(): array
    {
        return [];
    }

    private function resolveTone(string | array | null $color): string
    {
        if (is_string($color) && in_array($color, ['primary', 'success', 'warning', 'danger', 'info', 'gray'], true)) {
            return $color;
        }

        return 'primary';
    }

    private function validDate(?string $date): ?string
    {
        if (! is_string($date) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            return null;
        }

        $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $parsedDate instanceof DateTimeImmutable && $parsedDate->format('Y-m-d') === $date ? $date : null;
    }
}
