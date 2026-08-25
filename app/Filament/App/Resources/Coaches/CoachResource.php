<?php

namespace App\Filament\App\Resources\Coaches;

use App\Filament\App\Resources\Coaches\Pages\CreateCoach;
use App\Filament\App\Resources\Coaches\Pages\EditCoach;
use App\Filament\App\Resources\Coaches\Pages\ListCoaches;
use App\Filament\App\Resources\Coaches\Schemas\CoachForm;
use App\Filament\App\Resources\Coaches\Tables\CoachesTable;
use App\Models\Coach;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class CoachResource extends Resource
{
    protected static ?string $model = Coach::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string | UnitEnum | null $navigationGroup = 'Data Master';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $navigationLabel = 'Pelatih';

    protected static ?string $modelLabel = 'pelatih';

    protected static ?string $pluralModelLabel = 'pelatih';

    public static function form(Schema $schema): Schema
    {
        return CoachForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CoachesTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('tenant_id', auth()->user()?->tenant_id)
            ->with(['user:id,tenant_id,name,email,phone,role']);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCoaches::route('/'),
            'create' => CreateCoach::route('/create'),
            'edit' => EditCoach::route('/{record}/edit'),
        ];
    }
}
