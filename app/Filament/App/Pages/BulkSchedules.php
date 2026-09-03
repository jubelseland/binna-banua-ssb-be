<?php

namespace App\Filament\App\Pages;

use App\Filament\App\Resources\Schedules\ScheduleResource;
use App\Models\Squad;
use App\Models\TrainingPeriod;
use App\Models\User;
use App\Services\ScheduleTemplateService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

class BulkSchedules extends Page
{
    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string | UnitEnum | null $navigationGroup = 'Latihan';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Tambah Jadwal Massal';

    protected static ?string $slug = 'jadwal-latihan/massal';

    protected string $view = 'filament.app.pages.bulk-schedules';

    public function getBreadcrumbs(): array
    {
        return [
            ScheduleResource::getUrl('index') => 'Data Jadwal Latihan',
            'Tambah Jadwal Massal',
        ];
    }

    public function getBreadcrumb(): ?string
    {
        return 'Tambah Jadwal Massal';
    }

    public function getTitle(): string | Htmlable
    {
        return 'Tambah Jadwal Massal';
    }

    public ?string $squadId = null;

    public ?string $trainingPeriodId = null;

    public ?int $selectedDay = null;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ScheduleResource::canCreate();
    }

    /** @return Collection<int, Squad> */
    public function squads(): Collection
    {
        return Squad::query()
            ->where('tenant_id', auth()->user()?->tenant_id)
            ->orderBy('name')
            ->get();
    }

    /** @return Collection<int, TrainingPeriod> */
    public function trainingPeriods(): Collection
    {
        return TrainingPeriod::query()
            ->where('tenant_id', auth()->user()?->tenant_id)
            ->orderByDesc('start_date')
            ->get();
    }

    public function chooseDay(int $day): void
    {
        $this->selectedDay = $day;
        $this->mountAction('addBulkSchedule');
    }

    /** @return array<int, Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('addBulkSchedule')
                ->label('Tambah Jadwal')
                ->schema([
                    Select::make('day_of_week')
                        ->label('Hari')
                        ->options(ScheduleResource::dayOptions())
                        ->default(fn (): ?int => $this->selectedDay)
                        ->required(),
                    TimePicker::make('start_time')->label('Jam mulai')->seconds(false)->required(),
                    TimePicker::make('end_time')->label('Jam selesai')->seconds(false)->required(),
                    TextInput::make('location')->label('Lokasi')->maxLength(150),
                    TextInput::make('training_focus')->label('Fokus latihan')->maxLength(150),
                ])
                ->disabled(fn (): bool => blank($this->squadId) || blank($this->trainingPeriodId))
                ->action(function (array $data): void {
                    $user = auth()->user();
                    abort_unless($user instanceof User, 403);
                    abort_unless(filled($this->squadId) && filled($this->trainingPeriodId), 422, 'Pilih tim dan periode akademik terlebih dahulu.');

                    app(ScheduleTemplateService::class)->create($user, [
                        ...$data,
                        'squad_id' => $this->squadId,
                        'training_period_id' => $this->trainingPeriodId,
                        'is_active' => true,
                    ]);

                    Notification::make()->success()->title('Jadwal berhasil dibuat')->send();
                }),
        ];
    }
}
