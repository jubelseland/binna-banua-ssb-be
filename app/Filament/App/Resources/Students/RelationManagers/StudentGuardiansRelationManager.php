<?php

namespace App\Filament\App\Resources\Students\RelationManagers;

use App\Exceptions\ApiException;
use App\Exceptions\PhoneNumberValidationException;
use App\Models\Student;
use App\Models\StudentGuardian;
use App\Models\User;
use App\Services\PhoneNumberNormalizer;
use App\Services\PhoneNumberUniqueness;
use App\Services\StudentGuardianService;
use App\Support\StudentValueLabel;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class StudentGuardiansRelationManager extends RelationManager
{
    protected static string $relationship = 'guardians';

    protected static ?string $title = 'Orang Tua / Wali';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        $user = auth()->user();

        return $ownerRecord instanceof Student
            && $user instanceof User
            && (string) $ownerRecord->tenant_id === (string) $user->tenant_id
            && ($user->hasRole('admin') || $user->hasPermission('student.guardian.manage'));
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components($this->formComponents());
    }

    public function table(Table $table): Table
    {
        $studentId = (string) $this->getOwnerRecord()->getKey();

        return $table
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable(),
                TextColumn::make('relation')->label('Hubungan')->formatStateUsing(fn (?string $state): ?string => StudentValueLabel::guardianRelation($state))->badge(),
                TextColumn::make('occupation')->label('Pekerjaan'),
                TextColumn::make('phone')->label('Telepon'),
                TextColumn::make('email')->label('Email'),
                IconColumn::make('is_primary_contact')->label('Kontak utama')->boolean(),
            ])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->orderByDesc('is_primary_contact')
                ->orderByDesc('created_at')
                ->orderByDesc('id'))
            ->headerActions([
                Action::make('createGuardian')
                    ->label('Tambah Orang Tua / Wali')
                    ->schema($this->formComponents())
                    ->visible(fn (): bool => static::canManage())
                    ->action(function (array $data, Action $action, Schema $schema) use ($studentId): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User, 403);

                        static::executeGuardianMutation(
                            fn (): StudentGuardian => app(StudentGuardianService::class)->createForAdmin($user, [
                                'student_id' => $studentId,
                                ...$data,
                            ]),
                            $action,
                            $schema,
                        );

                        $this->refreshTableRecords(resetSearch: true);
                    }),
            ])
            ->recordActions([
                Action::make('editGuardian')
                    ->label('Edit')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->iconButton()
                    ->tooltip('Edit wali')
                    ->schema($this->formComponents())
                    ->fillForm(fn (StudentGuardian $record): array => $record->toArray())
                    ->visible(fn (): bool => static::canManage())
                    ->action(function (StudentGuardian $record, array $data, Action $action, Schema $schema): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User, 403);

                        static::executeGuardianMutation(
                            fn (): StudentGuardian => app(StudentGuardianService::class)->updateForAdmin($user, (string) $record->id, $data),
                            $action,
                            $schema,
                        );

                        $this->refreshTableRecords();
                    }),
                Action::make('deleteGuardian')
                    ->label('Hapus')
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->iconButton()
                    ->tooltip('Hapus wali')
                    ->requiresConfirmation()
                    ->visible(fn (): bool => static::canManage())
                    ->action(function (StudentGuardian $record): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User, 403);

                        app(StudentGuardianService::class)->deleteForAdmin($user, (string) $record->id);

                        $this->refreshTableRecords();
                    }),
            ]);
    }

    /** @return array<int, Component> */
    private function formComponents(): array
    {
        return [
            TextInput::make('name')
                ->label('Nama orang tua / wali')
                ->mutateStateForValidationUsing(fn (mixed $state): mixed => static::trimString($state))
                ->dehydrateStateUsing(fn (mixed $state): ?string => static::nullableTrimmedString($state))
                ->required()
                ->minLength(2)
                ->maxLength(150)
                ->validationMessages([
                    'required' => 'Nama orang tua / wali wajib diisi.',
                    'min' => 'Nama orang tua / wali minimal 2 karakter.',
                    'max' => 'Nama orang tua / wali maksimal 150 karakter.',
                ]),
            Select::make('relation')
                ->label('Hubungan')
                ->options([
                    'father' => 'Ayah',
                    'mother' => 'Ibu',
                    'guardian' => 'Wali',
                    'other' => 'Lainnya',
                ])
                ->required()
                ->in(['father', 'mother', 'guardian', 'other'])
                ->validationMessages([
                    'required' => 'Hubungan wajib dipilih.',
                    'in' => 'Hubungan tidak valid.',
                ]),
            TextInput::make('occupation')
                ->label('Pekerjaan')
                ->nullable()
                ->mutateStateForValidationUsing(fn (mixed $state): mixed => static::trimString($state))
                ->dehydrateStateUsing(fn (mixed $state): ?string => static::nullableTrimmedString($state))
                ->maxLength(100)
                ->validationMessages([
                    'max' => 'Pekerjaan maksimal 100 karakter.',
                ]),
            TextInput::make('phone')
                ->label('Telepon')
                ->nullable()
                ->mutateStateForValidationUsing(fn (mixed $state): mixed => static::trimString($state))
                ->dehydrateStateUsing(fn (mixed $state): ?string => static::nullableTrimmedString($state))
                ->maxLength(30)
                ->rules(fn (TextInput $component): array => [
                    static::validPhoneNumberRule(),
                    static::uniquePhoneNumberRule($component),
                ])
                ->validationMessages([
                    'max' => 'Nomor telepon maksimal 30 karakter.',
                ])
                ->helperText('Contoh: 081234567890 atau +6281234567890.'),
            TextInput::make('email')
                ->label('Email')
                ->nullable()
                ->mutateStateForValidationUsing(fn (mixed $state): mixed => static::trimString($state))
                ->dehydrateStateUsing(fn (mixed $state): ?string => static::nullableTrimmedString($state))
                ->email()
                ->maxLength(150)
                ->validationMessages([
                    'email' => 'Format email tidak valid.',
                    'max' => 'Email maksimal 150 karakter.',
                ]),
            Textarea::make('address')
                ->label('Alamat')
                ->nullable()
                ->mutateStateForValidationUsing(fn (mixed $state): mixed => static::trimString($state))
                ->dehydrateStateUsing(fn (mixed $state): ?string => static::nullableTrimmedString($state))
                ->maxLength(1000)
                ->rows(3)
                ->validationMessages([
                    'max' => 'Alamat maksimal 1000 karakter.',
                ]),
            Toggle::make('is_primary_contact')
                ->label('Kontak utama')
                ->default(false),
            Toggle::make('is_emergency_contact')
                ->label('Kontak darurat')
                ->default(false),
            Textarea::make('notes')
                ->label('Catatan')
                ->nullable()
                ->mutateStateForValidationUsing(fn (mixed $state): mixed => static::trimString($state))
                ->dehydrateStateUsing(fn (mixed $state): ?string => static::nullableTrimmedString($state))
                ->maxLength(1000)
                ->rows(3)
                ->validationMessages([
                    'max' => 'Catatan maksimal 1000 karakter.',
                ]),
        ];
    }

    private static function executeGuardianMutation(Closure $mutation, Action $action, Schema $schema): void
    {
        try {
            $mutation();
        } catch (ValidationException $exception) {
            static::throwSchemaValidationException($exception, $schema);
        } catch (ApiException $exception) {
            Notification::make()
                ->title($exception->getMessage())
                ->danger()
                ->send();

            $action->halt();
        }
    }

    private static function throwSchemaValidationException(ValidationException $exception, Schema $schema): never
    {
        $statePath = $schema->getStatePath();
        $mappedErrors = [];

        foreach ($exception->errors() as $key => $messages) {
            $targetKey = filled($statePath) && ! str_starts_with($key, "{$statePath}.")
                ? "{$statePath}.{$key}"
                : $key;
            $mappedErrors[$targetKey] = $messages;
        }

        throw ValidationException::withMessages($mappedErrors);
    }

    private static function validPhoneNumberRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || blank($value)) {
                return;
            }

            try {
                $region = str_starts_with(trim($value), '+')
                    ? null
                    : config('phone_registry.default_region');

                app(PhoneNumberNormalizer::class)->normalize($value, $region);
            } catch (PhoneNumberValidationException) {
                $fail('Nomor telepon tidak valid. Periksa kembali format nomor telepon.');
            }
        };
    }

    private static function uniquePhoneNumberRule(TextInput $component): Closure
    {
        $record = $component->getRecord();
        $record = $record instanceof Model ? $record : null;
        $tenantId = auth()->user()?->tenant_id;

        return function (string $attribute, mixed $value, Closure $fail) use ($record, $tenantId): void {
            if (! is_string($value) || blank($value)) {
                return;
            }

            if (app(PhoneNumberUniqueness::class)->hasConflict($value, $tenantId, $record)) {
                $fail('Nomor telepon sudah digunakan identitas lain.');
            }
        };
    }

    private static function trimString(mixed $state): mixed
    {
        return is_string($state) ? trim($state) : $state;
    }

    private static function nullableTrimmedString(mixed $state): ?string
    {
        if (! is_string($state)) {
            return null;
        }

        $trimmed = trim($state);

        return $trimmed !== '' ? $trimmed : null;
    }

    private static function canManage(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('admin') || $user->hasPermission('student.guardian.manage'));
    }

    private function refreshTableRecords(bool $resetSearch = false): void
    {
        if ($resetSearch) {
            $this->resetTableSearch();
        }

        $this->resetTable();
        $this->forceRender();
    }
}
