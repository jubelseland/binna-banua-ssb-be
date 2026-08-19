<?php

namespace App\Filament\App\Resources\Batches\Tables;

use App\Enums\AgeCategory;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class BatchesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('age_category')
                    ->label('Kategori usia')
                    ->badge()
                    ->sortable(),
                TextColumn::make('coach.name')
                    ->label('Pelatih')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('description')
                    ->label('Deskripsi')
                    ->limit(40)
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('age_category')
                    ->label('Kategori usia')
                    ->options(AgeCategory::class),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
