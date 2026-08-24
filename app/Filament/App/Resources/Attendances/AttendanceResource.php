<?php

namespace App\Filament\App\Resources\Attendances;

use App\Filament\App\Resources\Attendances\Pages\ManageAttendances;
use App\Filament\App\Resources\Attendances\Tables\AttendancesTable;
use App\Models\Attendance;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * @extends \Filament\Resources\Resource<Attendance>
 */
class AttendanceResource extends Resource
{
    protected static ?string $model = Attendance::class;

    protected static bool $isScopedToTenant = false;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string | UnitEnum | null $navigationGroup = 'Kegiatan SSB';

    protected static ?string $navigationLabel = 'Absensi siswa';

    protected static ?string $modelLabel = 'absensi siswa';

    protected static ?string $pluralModelLabel = 'absensi siswa';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return AttendancesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAttendances::route('/'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['student:id,batch_id,name', 'schedule:id,batch_id,session_date,start_time,end_time,location', 'schedule.batch:id,tenant_id,name', 'recorder:id,name'])
            ->whereHas('schedule.batch', fn (Builder $query): Builder => $query
                ->where('tenant_id', auth()->user()?->tenant_id));
    }
}
