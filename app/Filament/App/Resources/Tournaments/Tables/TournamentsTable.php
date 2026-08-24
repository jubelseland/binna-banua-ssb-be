<?php

namespace App\Filament\App\Resources\Tournaments\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TournamentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('start_date', 'desc')
            ->columns([
                TextColumn::make('name')->label('Nama turnamen')->searchable()->sortable(),
                TextColumn::make('age_category')->label('Kategori usia')->placeholder('—'),
                TextColumn::make('location')->label('Lokasi')->placeholder('—'),
                TextColumn::make('start_date')->label('Mulai')->date()->sortable(),
                TextColumn::make('end_date')->label('Selesai')->date()->placeholder('—'),
                TextColumn::make('status')->label('Status')->badge()->sortable(),
                TextColumn::make('external_source')->label('Sumber')->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options([
                    'upcoming' => 'Akan datang', 'ongoing' => 'Berlangsung', 'completed' => 'Selesai',
                ]),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }
}
