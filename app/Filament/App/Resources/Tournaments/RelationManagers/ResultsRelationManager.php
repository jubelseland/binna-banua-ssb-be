<?php

namespace App\Filament\App\Resources\Tournaments\RelationManagers;

use App\Models\TournamentParticipant;
use App\Models\User;
use App\Services\TournamentService;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ResultsRelationManager extends RelationManager
{
    protected static string $relationship = 'results';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('student_id')
                    ->label('Siswa')
                    ->relationship('student', 'name', fn (Builder $query): Builder => $query
                        ->whereIn('id', TournamentParticipant::query()
                            ->where('tournament_id', $this->getOwnerRecord()->getKey())
                            ->select('student_id')))
                    ->searchable()
                    ->preload()
                    ->native(false)
                    ->required()
                    ->disabledOn('edit')
                    ->dehydrated(),
                DatePicker::make('match_date')
                    ->label('Tanggal pertandingan')
                    ->native(false)
                    ->nullable(),
                TextInput::make('opponent')
                    ->label('Lawan')
                    ->maxLength(100)
                    ->nullable(),
                Select::make('result')
                    ->label('Hasil')
                    ->options([
                        'menang' => 'Menang',
                        'kalah' => 'Kalah',
                        'seri' => 'Seri',
                    ])
                    ->native(false)
                    ->nullable()
                    ->requiredWithout('ranking'),
                TextInput::make('ranking')
                    ->label('Peringkat')
                    ->maxLength(30)
                    ->nullable()
                    ->requiredWithout('result'),
                Textarea::make('notes')
                    ->label('Catatan')
                    ->rows(4)
                    ->maxLength(5000)
                    ->nullable()
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('student.name')
            ->columns([
                TextColumn::make('student.name')
                    ->label('Siswa')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('match_date')
                    ->label('Tanggal')
                    ->date()
                    ->sortable(),
                TextColumn::make('opponent')
                    ->label('Lawan')
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('result')
                    ->label('Hasil')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): ?string => match ($state) {
                        'menang' => 'Menang',
                        'kalah' => 'Kalah',
                        'seri' => 'Seri',
                        default => $state,
                    }),
                TextColumn::make('ranking')
                    ->label('Peringkat')
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('notes')
                    ->label('Catatan')
                    ->limit(50)
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah hasil')
                    ->using(function (array $data, ResultsRelationManager $livewire): Model {
                        /** @var User $user */
                        $user = auth()->user();

                        return app(TournamentService::class)->recordResult(
                            $user,
                            (string) $livewire->getOwnerRecord()->getKey(),
                            $data,
                        );
                    }),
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
