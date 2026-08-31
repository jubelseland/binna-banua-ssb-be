<?php

namespace App\Filament\App\Resources\Squads\RelationManagers;

use App\Models\CoachProfile;
use App\Models\CoachSquadAssignment;
use App\Models\Squad;
use App\Models\User;
use App\Services\SquadMembershipService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class CoachAssignmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'coachAssignments';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        $user = auth()->user();

        return $ownerRecord instanceof Squad
            && $user instanceof User
            && (string) $ownerRecord->tenant_id === (string) $user->tenant_id
            && ($user->hasRole('admin') || $user->hasPermission('squad.view'));
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components($this->formComponents());
    }

    public function table(Table $table): Table
    {
        $squadId = (string) $this->getOwnerRecord()->getKey();

        return $table
            ->columns([
                TextColumn::make('coachProfile.employee.full_name')->label('Coach')->searchable(),
                TextColumn::make('assignment_type')->label('Tipe')->badge(),
                TextColumn::make('starts_at')->label('Mulai')->date(),
                TextColumn::make('ends_at')->label('Selesai')->date(),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->headerActions([
                Action::make('assignCoach')
                    ->label('Tambah Coach')
                    ->schema($this->formComponents())
                    ->visible(fn (): bool => static::canAssign())
                    ->action(function (array $data) use ($squadId): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User, 403);

                        app(SquadMembershipService::class)->assignCoach($user, [
                            ...$data,
                            'squad_id' => $squadId,
                        ]);
                    }),
            ])
            ->recordActions([
                Action::make('endAssignment')
                    ->label('Akhiri')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (CoachSquadAssignment $record): bool => static::canEnd() && $record->is_active)
                    ->action(function (CoachSquadAssignment $record): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User, 403);

                        app(SquadMembershipService::class)->endCoachAssignment($user, (string) $record->id);
                    }),
            ]);
    }

    /** @return array<int, Component> */
    private function formComponents(): array
    {
        return [
            Select::make('coach_profile_id')
                ->label('Coach')
                ->options(fn (): array => CoachProfile::query()
                    ->where('tenant_id', auth()->user()?->tenant_id)
                    ->with('employee')
                    ->get()
                    ->mapWithKeys(fn (CoachProfile $coach): array => [$coach->id => $coach->employee?->full_name ?? (string) $coach->id])
                    ->all())
                ->searchable()
                ->preload()
                ->required(),
            Select::make('assignment_type')->label('Tipe')->options([
                CoachSquadAssignment::TYPE_HEAD => 'Head Coach',
                CoachSquadAssignment::TYPE_ASSISTANT => 'Assistant Coach',
            ])->required(),
            DatePicker::make('starts_at')->label('Mulai')->default(now()->toDateString())->required(),
        ];
    }

    private static function canAssign(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('admin') || $user->hasPermission('squad.coach.assign'));
    }

    private static function canEnd(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('admin') || $user->hasPermission('squad.coach.end_assignment'));
    }
}
