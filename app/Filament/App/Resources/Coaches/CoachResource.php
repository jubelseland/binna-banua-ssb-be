<?php

namespace App\Filament\App\Resources\Coaches;

use App\Filament\App\Resources\TenantResource;
use App\Models\CoachProfile;
use App\Models\User;
use App\Services\CoachProfileService;
use App\Services\EmployeeService;
use App\Support\CoachPhotoStorage;
use App\Support\ImageStorage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use UnitEnum;

class CoachResource extends TenantResource
{
    protected static ?string $model = CoachProfile::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Personel';

    protected static ?string $navigationLabel = 'List Pelatih';

    protected static ?string $modelLabel = 'Pelatih';

    protected static ?string $pluralModelLabel = 'Pelatih';

    protected static string $viewPermission = 'coach.view';

    protected static ?string $createPermission = 'coach.create';

    protected static ?string $updatePermission = 'coach.update';

    protected static array $formFields = ['employee_id' => ['type' => 'relation', 'model' => 'App\Models\Employee', 'display' => 'full_name'], 'license_number' => 'text', 'coaching_notes' => 'textarea'];

    protected static array $tableFields = ['employee.full_name' => 'text', 'squads.name' => 'text', 'license_number' => 'text'];

    protected static array $filters = [];

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components(static::coachFormComponents());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('squads'))
            ->columns([
                TextColumn::make('employee.full_name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('teams')
                    ->label('Tim yang diajar')
                    ->state(fn (CoachProfile $record): string => $record->squads->pluck('name')->join(', ') ?: 'Belum ditentukan'),
                TextColumn::make('license_number')->label('Lisensi'),
                IconColumn::make('employee.is_active')->label('Aktif')->boolean(),
            ])->recordActions([
                Action::make('editCoach')
                    ->label('Edit')
                    ->schema(static::coachFormComponents())
                    ->fillForm(fn (CoachProfile $record): array => [
                        ...$record->only(['employee_id', 'license_number', 'coaching_notes']),
                        'photo_path' => $record->getRawOriginal('photo_path'),
                    ])
                    ->visible(fn (CoachProfile $record): bool => static::canEdit($record))
                    ->action(function (CoachProfile $record, array $data): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && static::canEdit($record), 403);
                        app(CoachProfileService::class)->update($user, (string) $record->id, $data);
                        Notification::make()->success()->title('Profil coach diperbarui')->send();
                    }),
                Action::make('activate')
                    ->label('Aktifkan')
                    ->color('success')
                    ->visible(fn (CoachProfile $record): bool => $record->employee?->is_active === false && static::canStatus($record, 'coach.activate'))
                    ->action(function (CoachProfile $record): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && static::canStatus($record, 'coach.activate'), 403);
                        abort_unless($record->employee !== null, 404);
                        app(EmployeeService::class)->setActive($user, (string) $record->employee->id, true);
                        Notification::make()->success()->title('Coach diaktifkan')->send();
                    }),
                Action::make('deactivate')
                    ->label('Nonaktifkan')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (CoachProfile $record): bool => $record->employee?->is_active === true && static::canStatus($record, 'coach.deactivate'))
                    ->action(function (CoachProfile $record): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && static::canStatus($record, 'coach.deactivate'), 403);
                        abort_unless($record->employee !== null, 404);
                        app(EmployeeService::class)->setActive($user, (string) $record->employee->id, false);
                        Notification::make()->success()->title('Coach dinonaktifkan')->send();
                    }),
            ]);
    }

    /** @return array<int, Component> */
    public static function coachFormComponents(): array
    {
        return [
            Select::make('employee_id')
                ->label('Official')
                ->relationship(
                    'employee',
                    'full_name',
                    fn (Builder $query, ?CoachProfile $record): Builder => $query
                        ->where('tenant_id', auth()->user()?->tenant_id)
                        ->whereHas('user', function (Builder $userQuery): void {
                            $userQuery->whereExists(function (QueryBuilder $roleQuery): void {
                                $roleQuery
                                    ->selectRaw('1')
                                    ->from('user_roles')
                                    ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                                    ->whereColumn('user_roles.user_id', 'users.id')
                                    ->where('roles.tenant_id', auth()->user()?->tenant_id)
                                    ->where('roles.code', 'pelatih');
                            });
                        })
                        ->where(function (Builder $query) use ($record): void {
                            $query->whereDoesntHave('coachProfile');

                            if ($record?->employee_id !== null) {
                                $query->orWhereHas('coachProfile', fn (Builder $profileQuery): Builder => $profileQuery
                                    ->whereKey($record->getKey()));
                            }
                        }),
                )
                ->searchable()
                ->preload()
                ->required()
                ->helperText('Hanya Official dengan role Pelatih yang dapat dibuatkan profil pelatih.'),
            TextInput::make('license_number')->label('Nomor lisensi')->maxLength(100),
            Textarea::make('coaching_notes')->label('Catatan coaching')->rows(3),
            FileUpload::make('photo_path')
                ->label('Foto pelatih')
                ->image()
                ->disk('s3')
                ->visibility('private')
                ->fetchFileInformation(false)
                ->maxSize(ImageStorage::MAX_SIZE_KB)
                ->acceptedFileTypes(ImageStorage::acceptedMimeTypes())
                ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => CoachPhotoStorage::store($file))
                ->dehydrateStateUsing(fn (mixed $state): mixed => ImageStorage::guardPath($state, 'coaches/photos')),
        ];
    }

    private static function canStatus(CoachProfile $record, string $permission): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && (string) $record->tenant_id === (string) $user->tenant_id
            && ($user->hasRole('admin') || $user->hasPermission($permission));
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageCoaches::route('/'),
        ];
    }
}
