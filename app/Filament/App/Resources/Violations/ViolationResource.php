<?php

namespace App\Filament\App\Resources\Violations;

use App\Filament\App\Resources\Violations\Pages\ListViolations;
use App\Filament\App\Resources\Violations\Schemas\ViolationForm;
use App\Filament\App\Resources\Violations\Tables\ViolationsTable;
use App\Models\Violation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** @extends resource<Violation> */
class ViolationResource extends Resource
{
    protected static ?string $model = Violation::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedShieldExclamation;

    protected static string | UnitEnum | null $navigationGroup = 'Kegiatan SSB';

    protected static ?string $navigationLabel = 'Disiplin & pembinaan';

    protected static ?string $modelLabel = 'pelanggaran';

    protected static ?string $pluralModelLabel = 'pelanggaran';

    public static function form(Schema $schema): Schema
    {
        return ViolationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ViolationsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListViolations::route('/'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['student:id,tenant_id,name', 'victimStudent:id,tenant_id,name', 'reporter:id,name'])
            ->where('tenant_id', auth()->user()?->tenant_id)
            ->where('visibility', 'private');
    }
}
