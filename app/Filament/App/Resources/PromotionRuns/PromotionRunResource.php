<?php

namespace App\Filament\App\Resources\PromotionRuns;

use App\Filament\App\Resources\TenantResource;
use App\Models\PromotionRun;
use App\Models\Squad;
use App\Models\Student;
use App\Models\TrainingPeriod;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class PromotionRunResource extends TenantResource
{
    protected static ?string $model = PromotionRun::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Latihan';

    protected static ?string $navigationLabel = 'Kenaikan Tahunan';

    protected static ?string $modelLabel = 'Kenaikan Tahunan';

    protected static ?string $pluralModelLabel = 'Kenaikan Tahunan';

    protected static string $viewPermission = 'promotion.view';

    protected static array $formFields = ['training_period_id' => ['type' => 'relation', 'model' => 'App\Models\TrainingPeriod', 'display' => 'name'], 'from_reference_year' => 'number', 'to_reference_year' => 'number', 'effective_date' => 'date', 'idempotency_key' => 'text', 'promoted_count' => 'number', 'summary' => 'textarea'];

    protected static array $tableFields = ['trainingPeriod.name' => 'text', 'from_reference_year' => 'text', 'to_reference_year' => 'text', 'effective_date' => 'date', 'promoted_count' => 'text'];

    protected static array $filters = [];

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    /** @return array<int, Component> */
    public static function previewFormComponents(): array
    {
        return [
            static::periodSelect(),
            static::overridesRepeater(),
        ];
    }

    /** @return array<int, Component> */
    public static function executeFormComponents(): array
    {
        return [
            static::periodSelect(),
            TextInput::make('from_reference_year')->label('Reference year awal')->numeric()->integer()->required(),
            TextInput::make('to_reference_year')->label('Reference year tujuan')->numeric()->integer()->required(),
            DatePicker::make('effective_date')->label('Tanggal efektif')->required(),
            TextInput::make('idempotency_key')->label('Idempotency key')->required()->maxLength(120),
            static::overridesRepeater(),
        ];
    }

    private static function periodSelect(): Select
    {
        return Select::make('training_period_id')
            ->label('Periode akademik')
            ->options(fn (): array => TrainingPeriod::query()
                ->where('tenant_id', auth()->user()?->tenant_id)
                ->orderByDesc('start_date')
                ->pluck('name', 'id')
                ->all())
            ->searchable()
            ->preload()
            ->required();
    }

    private static function overridesRepeater(): Repeater
    {
        return Repeater::make('overrides')
            ->label('Override tujuan (opsional)')
            ->schema([
                Select::make('student_id')
                    ->label('Siswa')
                    ->options(fn (): array => Student::query()
                        ->where('tenant_id', auth()->user()?->tenant_id)
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->searchable()
                    ->required(),
                Select::make('squad_id')
                    ->label('Squad tujuan')
                    ->options(fn (): array => Squad::query()
                        ->where('tenant_id', auth()->user()?->tenant_id)
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->searchable()
                    ->required(),
            ])
            ->columns(2)
            ->default([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManagePromotionRuns::route('/'),
        ];
    }
}
