<?php

namespace App\Filament\App\Resources\SkillAssessments\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SkillAssessmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('assessment_date', 'desc')
            ->columns([
                TextColumn::make('assessment_date')
                    ->label('Tanggal penilaian')
                    ->date()
                    ->sortable(),
                TextColumn::make('student.name')
                    ->label('Siswa')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('coach.name')
                    ->label('Pelatih')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->sortable(),
                TextColumn::make('score')
                    ->label('Nilai')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('notes')
                    ->label('Catatan')
                    ->limit(50)
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('Kategori')
                    ->options([
                        'teknik' => 'Teknik',
                        'fisik' => 'Fisik',
                        'taktik' => 'Taktik',
                        'mental' => 'Mental',
                    ]),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
