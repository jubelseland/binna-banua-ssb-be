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
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ParticipantsRelationManager extends RelationManager
{
    protected static string $relationship = 'participants';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('student_id')
                    ->label('Siswa')
                    ->relationship('student', 'name', function (Builder $query): Builder {
                        $currentRecord = $this->getMountedAction()?->getRecord();

                        $assignedStudentIds = TournamentParticipant::query()
                            ->where('tournament_id', $this->getOwnerRecord()->getKey());

                        if ($currentRecord instanceof Model) {
                            $assignedStudentIds->whereKeyNot($currentRecord->getKey());
                        }

                        $assignedStudentIds
                            ->select('student_id');

                        return $query->whereNotIn('id', $assignedStudentIds);
                    })
                    ->searchable()
                    ->preload()
                    ->native(false)
                    ->required()
                    ->disabledOn('edit')
                    ->dehydrated(),
                TextInput::make('team_name')
                    ->label('Nama tim')
                    ->placeholder('Contoh: SSB Garuda U-12')
                    ->maxLength(100)
                    ->nullable(),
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
                TextColumn::make('team_name')
                    ->label('Nama tim')
                    ->placeholder('Belum diatur')
                    ->searchable()
                    ->sortable(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah peserta')
                    ->using(function (array $data, ParticipantsRelationManager $livewire): Model {
                        /** @var User $user */
                        $user = auth()->user();

                        return app(TournamentService::class)->assignParticipant(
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
