<?php

namespace App\Filament\App\Resources\Batches;

use App\Filament\App\Resources\Batches\Pages\ManageBatches;
use App\Filament\App\Resources\Batches\Schemas\BatchForm;
use App\Filament\App\Resources\Batches\Tables\BatchesTable;
use App\Models\Batch;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * @extends \Filament\Resources\Resource<Batch>
 */
class BatchResource extends Resource
{
    protected static ?string $model = Batch::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string | UnitEnum | null $navigationGroup = 'Data Master';

    protected static ?string $navigationLabel = 'Kelompok usia';

    protected static ?string $modelLabel = 'kelompok usia';

    protected static ?string $pluralModelLabel = 'kelompok usia';

    public static function form(Schema $schema): Schema
    {
        return BatchForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BatchesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageBatches::route('/'),
        ];
    }
}
