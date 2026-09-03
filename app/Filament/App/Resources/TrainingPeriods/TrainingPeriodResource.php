<?php

namespace App\Filament\App\Resources\TrainingPeriods;

use App\Actions\Training\SaveTrainingPeriod;
use App\Filament\App\Resources\TenantResource;
use App\Models\TrainingPeriod;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
use UnitEnum;

class TrainingPeriodResource extends TenantResource
{
    protected static ?string $model = TrainingPeriod::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Latihan';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Periode Akademik';

    protected static ?string $modelLabel = 'Periode Akademik';

    protected static ?string $pluralModelLabel = 'Periode Akademik';

    protected static string $viewPermission = 'training_period.view';

    protected static ?string $createPermission = 'training_period.create';

    protected static ?string $updatePermission = 'training_period.update';

    protected static array $formFields = ['name' => 'text', 'start_date' => 'date', 'end_date' => 'date', 'is_active' => 'boolean'];

    protected static array $tableFields = ['name' => 'text', 'start_date' => 'date', 'end_date' => 'date', 'is_active' => 'badge'];

    protected static array $filters = ['is_active' => ['true' => 'Aktif', 'false' => 'Tidak aktif']];

    public static function table(Table $table): Table
    {
        return parent::table($table)
            ->columns([
                TextColumn::make('name')->label('Nama periode')->searchable()->sortable(),
                TextColumn::make('start_date')->label('Mulai')->date()->sortable(),
                TextColumn::make('end_date')->label('Selesai')->date()->sortable(),
                TextColumn::make('is_active')->label('Status')->badge(),
            ])
            ->recordActions([
            Action::make('editPeriod')
                ->label('Edit')
                ->schema(static::periodFormComponents())
                ->fillForm(fn (TrainingPeriod $record): array => $record->toArray())
                ->visible(fn (TrainingPeriod $record): bool => static::canEdit($record))
                ->action(function (TrainingPeriod $record, array $data): void {
                    $user = auth()->user();
                    abort_unless($user instanceof User, 403);

                    app(SaveTrainingPeriod::class)($user, $data, $record);
                    Notification::make()->success()->title('Periode akademik diperbarui')->send();
                }),
            Action::make('activate')
                ->label('Aktifkan')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (TrainingPeriod $record): bool => ! $record->is_active && static::canToggle('training_period.activate'))
                ->action(function (TrainingPeriod $record): void {
                    $user = auth()->user();
                    abort_unless($user instanceof User, 403);

                    app(SaveTrainingPeriod::class)($user, ['is_active' => true], $record, 'training_period.activate');
                    Notification::make()->success()->title('Periode akademik diaktifkan')->send();
                }),
            Action::make('deactivate')
                ->label('Nonaktifkan')
                ->color('warning')
                ->requiresConfirmation()
                ->visible(fn (TrainingPeriod $record): bool => $record->is_active && static::canToggle('training_period.deactivate'))
                ->action(function (TrainingPeriod $record): void {
                    $user = auth()->user();
                    abort_unless($user instanceof User, 403);

                    app(SaveTrainingPeriod::class)($user, ['is_active' => false], $record, 'training_period.deactivate');
                    Notification::make()->success()->title('Periode akademik dinonaktifkan')->send();
                }),
        ]);
    }

    /** @return array<int, Component> */
    public static function periodFormComponents(): array
    {
        return [
            TextInput::make('name')->label('Nama')->required()->maxLength(100),
            DatePicker::make('start_date')
                ->label('Mulai')
                ->required()
                ->live(onBlur: true)
                ->afterStateUpdated(function (Set $set, ?string $state): void {
                    if (blank($state)) {
                        return;
                    }

                    $set('end_date', Carbon::parse($state)
                        ->addMonthsNoOverflow(4)
                        ->subDay()
                        ->toDateString());
                }),
            DatePicker::make('end_date')
                ->label('Selesai (4 bulan)')
                ->required()
                ->readOnly()
                ->afterOrEqual('start_date')
                ->helperText('Periode akademik berlangsung selama 4 bulan.'),
            Toggle::make('is_active')->label('Aktif'),
        ];
    }

    private static function canToggle(string $permission): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('admin') || $user->hasPermission($permission));
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageTrainingPeriods::route('/'),
        ];
    }
}
