<?php

namespace App\Filament\App\Widgets;

use App\Filament\App\Resources\Students\StudentResource;
use App\Models\Student;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Widget;
use Livewire\Attributes\On;

class StudentSummaryStats extends Widget
{
    protected static bool $isLazy = false;

    protected int | string | array $columnSpan = 'full';

    protected string $view = 'filament.app.widgets.student-summary-stats';

    #[On('student-summary-updated')]
    public function refreshSummary(): void
    {
    }

    /** @return array{cards: list<array{label: string, value: string, description: string, tone: string, icon: Heroicon}>} */
    protected function getViewData(): array
    {
        $query = StudentResource::getEloquentQuery();
        $total = (clone $query)->count();
        $active = (clone $query)->where('player_status', 'active')->count();
        $pendingReview = (clone $query)->whereIn('registration_status', ['submitted', 'under_review'])->count();
        $readyToActivate = (clone $query)
            ->where('registration_status', 'accepted')
            ->whereIn('player_status', ['pending', 'inactive'])
            ->count();

        return [
            'cards' => [
                [
                    'label' => 'Total siswa',
                    'value' => $this->formatCount($total),
                    'description' => 'Seluruh data siswa',
                    'tone' => 'primary',
                    'icon' => Heroicon::OutlinedUsers,
                ],
                [
                    'label' => 'Siswa aktif',
                    'value' => $this->formatCount($active),
                    'description' => 'Siap mengikuti latihan',
                    'tone' => 'success',
                    'icon' => Heroicon::OutlinedCheckCircle,
                ],
                [
                    'label' => 'Menunggu review',
                    'value' => $this->formatCount($pendingReview),
                    'description' => 'Pendaftaran perlu diproses',
                    'tone' => $pendingReview > 0 ? 'warning' : 'success',
                    'icon' => Heroicon::OutlinedClock,
                ],
                [
                    'label' => 'Perlu diaktifkan',
                    'value' => $this->formatCount($readyToActivate),
                    'description' => 'Sudah diterima, belum aktif',
                    'tone' => $readyToActivate > 0 ? 'info' : 'success',
                    'icon' => Heroicon::OutlinedPlayCircle,
                ],
            ],
        ];
    }

    private function formatCount(int $count): string
    {
        return number_format($count, 0, ',', '.');
    }
}
