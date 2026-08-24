<?php

namespace App\Filament\App\Resources\Violations\Tables;

use App\Models\User;
use App\Models\Violation;
use App\Services\ViolationService;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ViolationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('incident_date', 'desc')
            ->columns([
                TextColumn::make('incident_date')->label('Tanggal')->date()->sortable(),
                TextColumn::make('student.name')->label('Pelaku')->searchable()->placeholder('—'),
                TextColumn::make('victimStudent.name')->label('Korban')->searchable()->placeholder('—'),
                TextColumn::make('category')->label('Kategori')->badge()->searchable()->sortable(),
                TextColumn::make('severity')->label('Keparahan')->badge()->sortable(),
                TextColumn::make('status')->label('Status')->badge()->sortable(),
                TextColumn::make('action_taken')->label('Tindak lanjut')->limit(40)->placeholder('—'),
                TextColumn::make('reporter.name')->label('Dicatat oleh')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('severity')->label('Keparahan')->options([
                    'ringan' => 'Ringan', 'sedang' => 'Sedang', 'berat' => 'Berat',
                ]),
                SelectFilter::make('status')->label('Status')->options([
                    'dalam_proses' => 'Dalam proses', 'selesai' => 'Selesai',
                ]),
            ])
            ->recordActions([
                EditAction::make()
                    ->modalHeading('Perbarui pembinaan')
                    ->modalWidth('3xl')
                    ->using(function (array $data, Violation $record): Violation {
                        /** @var User $user */
                        $user = auth()->user();
                        $attributes = array_intersect_key($data, array_flip(['action_taken', 'status']));

                        return app(ViolationService::class)->update($user, (string) $record->getKey(), $attributes);
                    }),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }
}
