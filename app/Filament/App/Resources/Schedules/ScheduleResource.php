<?php

namespace App\Filament\App\Resources\Schedules;

use App\Filament\App\Resources\Schedules\Pages\ManageSchedules;
use App\Filament\App\Resources\Schedules\Schemas\ScheduleForm;
use App\Filament\App\Resources\Schedules\Tables\SchedulesTable;
use App\Models\Schedule;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * @extends \Filament\Resources\Resource<Schedule>
 */
class ScheduleResource extends Resource
{
    protected static ?string $model = Schedule::class;

    protected static bool $isScopedToTenant = false;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $recordTitleAttribute = 'session_date';

    protected static string | UnitEnum | null $navigationGroup = 'Kegiatan SSB';

    protected static ?string $navigationLabel = 'Jadwal latihan';

    protected static ?string $modelLabel = 'jadwal latihan';

    protected static ?string $pluralModelLabel = 'jadwal latihan';

    public static function form(Schema $schema): Schema
    {
        return ScheduleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SchedulesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSchedules::route('/'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('batch', fn (Builder $query): Builder => $query
                ->where('tenant_id', auth()->user()?->tenant_id));
    }
}
