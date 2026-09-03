<?php

namespace App\Filament\App\Pages;

use App\Filament\App\Resources\Squads\SquadResource;
use App\Models\Squad;
use App\Models\Student;
use App\Models\User;
use App\Services\SquadMembershipService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Component;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ListTeams extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string | UnitEnum | null $navigationGroup = 'Siswa';

    protected static ?string $navigationLabel = 'List Tim';

    protected static ?string $title = 'List Tim';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.app.pages.list-teams';

    public static function canAccess(): bool
    {
        return SquadResource::canViewAny();
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Kode Tim')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama Tim')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('ageClass.name')
                    ->label('Kelompok Usia')
                    ->badge()
                    ->sortable(),
                TextColumn::make('ageClass.age')
                    ->label('Usia')
                    ->formatStateUsing(fn (?int $state): string => $state === null ? '-' : $state . ' tahun')
                    ->sortable(),
                TextColumn::make('active_members_count')
                    ->label('Siswa Aktif')
                    ->badge()
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('assignStudents')
                    ->label('Assign Siswa')
                    ->schema(fn (Squad $record): array => static::assignmentForm($record))
                    ->visible(fn (): bool => static::canAssign())
                    ->action(function (Squad $record, array $data): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User, 403);

                        $count = app(SquadMembershipService::class)->assignMany(
                            $user,
                            $record,
                            array_values(array_filter((array) ($data['student_ids'] ?? []), filled(...))),
                            $data,
                        );

                        Notification::make()
                            ->success()
                            ->title('Siswa berhasil di-assign')
                            ->body("{$count} siswa masuk ke tim {$record->name}.")
                            ->send();
                    }),
            ]);
    }

    protected function getTableQuery(): Builder
    {
        return SquadResource::getEloquentQuery()
            ->with('ageClass')
            ->withCount([
                'memberships as active_members_count' => fn (Builder $query): Builder => $query->where('status', 'active'),
            ]);
    }

    /** @return array<int, Component> */
    private static function assignmentForm(Squad $squad): array
    {
        return [
            Select::make('student_ids')
                ->label('Siswa')
                ->options(static::eligibleStudentOptions($squad))
                ->multiple()
                ->searchable()
                ->preload()
                ->required()
                ->helperText('Pilih satu siswa untuk assign satu per satu, atau beberapa siswa sekaligus. Hanya siswa dengan usia yang sesuai kelompok usia tim yang tersedia.'),
            DatePicker::make('starts_at')
                ->label('Tanggal mulai')
                ->default(now()->toDateString())
                ->required(),
            Textarea::make('notes')
                ->label('Catatan')
                ->rows(3),
        ];
    }

    /** @return array<string, string> */
    private static function eligibleStudentOptions(Squad $squad): array
    {
        $user = auth()->user();
        $age = $squad->ageClass?->age;

        if (! $user instanceof User || $age === null || (string) $squad->tenant_id !== (string) $user->tenant_id) {
            return [];
        }

        $today = now()->startOfDay();
        $latestBirthDate = $today->copy()->subYears($age);
        $earliestBirthDate = $today->copy()->subYears($age + 1)->addDay();

        return Student::query()
            ->where('tenant_id', $user->tenant_id)
            ->whereBetween('birth_date', [$earliestBirthDate->toDateString(), $latestBirthDate->toDateString()])
            ->whereDoesntHave('squadMemberships', fn (Builder $query): Builder => $query
                ->where('squad_id', $squad->getKey())
                ->where('status', 'active'))
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Student $student): array => [
                $student->getKey() => $student->name . ($student->nisn ? ' (' . $student->nisn . ')' : ''),
            ])
            ->all();
    }

    private static function canAssign(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('admin') || $user->hasPermission('squad.student.assign'));
    }
}
