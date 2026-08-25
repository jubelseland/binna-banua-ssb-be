<?php

namespace App\Filament\App\Resources\Coaches\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CoachesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('user.email')
                    ->label('Email akun')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('specialization')
                    ->label('Spesialisasi')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('phone')
                    ->label('Nomor telepon')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('join_date')
                    ->label('Tanggal bergabung')
                    ->date()
                    ->sortable()
                    ->placeholder('—'),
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
