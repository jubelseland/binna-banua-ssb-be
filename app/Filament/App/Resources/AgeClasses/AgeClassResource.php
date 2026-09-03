<?php

namespace App\Filament\App\Resources\AgeClasses;

use App\Filament\App\Resources\TenantResource;
use App\Models\AgeClass;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class AgeClassResource extends TenantResource
{
    protected static ?string $model = AgeClass::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Siswa';

    protected static ?string $navigationLabel = 'Usia';

    protected static ?string $modelLabel = 'Usia';

    protected static ?string $pluralModelLabel = 'Usia';

    protected static string $viewPermission = 'age_class.view';

    protected static ?string $createPermission = 'age_class.create';

    protected static ?string $updatePermission = 'age_class.update';

    protected static ?string $deletePermission = 'age_class.delete';

    protected static array $formFields = [
        'code' => ['type' => 'text', 'label' => 'Kode'],
        'name' => ['type' => 'text', 'label' => 'Nama'],
        'age' => ['type' => 'number', 'label' => 'Usia'],
        'is_active' => ['type' => 'boolean', 'label' => 'Status'],
    ];

    public static function table(Table $table): Table
    {
        return parent::table($table)->columns([
            TextColumn::make('code')->label('Kode')->searchable()->sortable(),
            TextColumn::make('name')->label('Nama')->searchable()->sortable(),
            TextColumn::make('age')->label('Usia')->formatStateUsing(fn (int $state): string => $state . ' tahun')->sortable(),
            TextColumn::make('is_active')
                ->label('Status')
                ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                ->badge(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageAgeClasses::route('/'),
        ];
    }
}
