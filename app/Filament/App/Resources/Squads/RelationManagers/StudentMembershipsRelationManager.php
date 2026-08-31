<?php

namespace App\Filament\App\Resources\Squads\RelationManagers;

use App\Models\Squad;
use App\Models\Student;
use App\Models\StudentSquadMembership;
use App\Models\User;
use App\Services\SquadMembershipService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class StudentMembershipsRelationManager extends RelationManager
{
    protected static string $relationship = 'memberships';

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
        return $schema->components($this->formSchema());
    }

    public function table(Table $table): Table
    {
        $squadId = (string) $this->getOwnerRecord()->getKey();

        return $table
            ->columns([
                TextColumn::make('student.name')->label('Siswa')->searchable(),
                TextColumn::make('starts_at')->label('Mulai')->date(),
                TextColumn::make('ends_at')->label('Selesai')->date(),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('source')->label('Sumber')->badge(),
            ])
            ->headerActions([
                Action::make('assignStudent')
                    ->label('Tambah Siswa')
                    ->schema($this->formSchema())
                    ->visible(fn (): bool => static::canAssign())
                    ->action(function (array $data) use ($squadId): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User, 403);

                        $student = Student::query()
                            ->where('tenant_id', $user->tenant_id)
                            ->whereKey($data['student_id'])
                            ->firstOrFail();
                        $squad = Squad::query()
                            ->where('tenant_id', $user->tenant_id)
                            ->whereKey($squadId)
                            ->firstOrFail();

                        app(SquadMembershipService::class)->assign($user, $student, $squad, $data);
                    }),
            ])
            ->recordActions([
                Action::make('endMembership')
                    ->label('Akhiri')
                    ->color('danger')
                    ->schema([
                        DatePicker::make('ends_at')->label('Tanggal selesai')->default(now()->toDateString())->required(),
                    ])
                    ->visible(fn (StudentSquadMembership $record): bool => static::canEnd() && $record->status === StudentSquadMembership::STATUS_ACTIVE)
                    ->action(function (StudentSquadMembership $record, array $data): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User, 403);

                        app(SquadMembershipService::class)->update($user, (string) $record->id, [
                            'ends_at' => $data['ends_at'],
                            'status' => StudentSquadMembership::STATUS_ENDED,
                        ]);
                    }),
            ]);
    }

    /** @return array<int, Component> */
    private function formSchema(): array
    {
        return [
            Select::make('student_id')
                ->label('Siswa')
                ->options(fn (): array => Student::query()
                    ->where('tenant_id', auth()->user()?->tenant_id)
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all())
                ->searchable()
                ->preload()
                ->required(),
            DatePicker::make('starts_at')->label('Mulai')->default(now()->toDateString())->required(),
            Textarea::make('notes')->label('Catatan')->rows(3),
        ];
    }

    private static function canAssign(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('admin') || $user->hasPermission('squad.student.assign'));
    }

    private static function canEnd(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('admin') || $user->hasPermission('squad.student.end_membership'));
    }
}
