<?php

namespace App\Filament\App\Resources\Students\Tables;

use App\Models\Student;
use App\Support\StudentPhotoStorage;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class StudentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('batch.name')
                    ->label('Kelompok')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('birthdate')
                    ->label('Tanggal lahir')
                    ->date()
                    ->sortable(),
                TextColumn::make('gender')
                    ->label('Jenis kelamin')
                    ->badge(),
                TextColumn::make('join_date')
                    ->label('Bergabung')
                    ->date()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('batch_id')
                    ->label('Kelompok')
                    ->relationship('batch', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'active' => 'Aktif',
                        'inactive' => 'Tidak aktif',
                        'alumni' => 'Alumni',
                    ]),
            ])
            ->recordActions([
                EditAction::make()
                    ->after(function (Student $record): void {
                        $previousPhotoPath = $record->getPrevious()['photo_url'] ?? null;

                        if (filled($previousPhotoPath) && $previousPhotoPath !== $record->photo_url) {
                            StudentPhotoStorage::delete($previousPhotoPath);
                        }
                    }),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
