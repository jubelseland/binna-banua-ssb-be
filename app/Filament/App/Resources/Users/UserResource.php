<?php

namespace App\Filament\App\Resources\Users;

use App\Filament\App\Resources\TenantResource;
use App\Models\Role;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;
use UnitEnum;

class UserResource extends TenantResource
{
    protected static ?string $model = User::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Akun & Akses';

    protected static ?string $navigationLabel = 'Users';

    protected static ?string $modelLabel = 'Users';

    protected static ?string $pluralModelLabel = 'Users';

    protected static string $viewPermission = 'user.view';

    protected static ?string $createPermission = 'user.create';

    protected static ?string $updatePermission = 'user.update';

    protected static array $formFields = ['name' => 'text', 'username' => 'text', 'email' => 'text', 'password' => 'password'];

    protected static array $tableFields = ['name' => 'text', 'username' => 'text', 'email' => 'text', 'is_active' => 'badge'];

    protected static array $filters = [];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama')->required(),
            TextInput::make('username')->label('Username')->required()->maxLength(100),
            TextInput::make('email')->label('Email')->email()->required(),
            TextInput::make('password')->label('Password')->password()->required(fn (string $operation): bool => $operation === 'create')->dehydrated(fn (?string $state): bool => filled($state)),
        ]);
    }

    public static function table(Table $table): Table
    {
        return parent::table($table)->recordActions([
            Action::make('assignRoles')
                ->label('Roles')
                ->schema([
                    Select::make('roles')
                        ->label('Roles')
                        ->multiple()
                        ->options(fn (): array => Role::query()
                            ->where('tenant_id', auth()->user()?->tenant_id)
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all()),
                ])
                ->fillForm(fn (User $record): array => [
                    'roles' => $record->roles()->pluck('roles.id')->all(),
                ])
                ->visible(fn (User $record): bool => ($user = auth()->user()) instanceof User
                    && ($user->hasRole('admin') || $user->hasPermission('user.assign_role')))
                ->action(function (User $record, array $data): void {
                    $user = auth()->user();
                    abort_unless($user instanceof User && ($user->hasRole('admin') || $user->hasPermission('user.assign_role')), 403);
                    abort_unless((string) $record->tenant_id === (string) $user->tenant_id, 404);
                    $roleIds = $data['roles'] ?? [];
                    $roles = Role::query()
                        ->where('tenant_id', $user->tenant_id)
                        ->whereIn('id', $roleIds)
                        ->get();

                    if ($roles->contains(fn (Role $role): bool => ! $role->is_system) && $record->employee === null) {
                        abort(422, 'User Custom Role wajib memiliki Employee record.');
                    }

                    $record->roles()->sync($roles->modelKeys());
                    $record->forgetPermissionCache();
                    Notification::make()->success()->title('Roles user diperbarui')->send();
                }),
            Action::make('activate')
                ->label('Aktifkan')
                ->color('success')
                ->visible(fn (User $record): bool => ! $record->is_active && static::canManageStatus($record, 'user.activate'))
                ->action(function (User $record): void {
                    static::authorizeStatus($record, 'user.activate');
                    $record->update(['is_active' => true]);
                }),
            Action::make('deactivate')
                ->label('Nonaktifkan')
                ->color('warning')
                ->requiresConfirmation()
                ->visible(fn (User $record): bool => $record->is_active && static::canManageStatus($record, 'user.deactivate'))
                ->action(function (User $record): void {
                    static::authorizeStatus($record, 'user.deactivate');
                    $record->update(['is_active' => false]);
                }),
            Action::make('resetPassword')
                ->label('Reset Password')
                ->schema([TextInput::make('password')->label('Password baru')->password()->required()->minLength(8)])
                ->visible(fn (User $record): bool => static::canManageStatus($record, 'user.reset_password'))
                ->action(function (User $record, array $data): void {
                    static::authorizeStatus($record, 'user.reset_password');
                    $record->update(['password' => Hash::make($data['password'])]);
                }),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageUsers::route('/'),
        ];
    }

    private static function canManageStatus(User $record, string $permission): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && (string) $record->tenant_id === (string) $user->tenant_id
            && ($user->hasRole('admin') || $user->hasPermission($permission));
    }

    private static function authorizeStatus(User $record, string $permission): void
    {
        abort_unless(static::canManageStatus($record, $permission), 403);
    }
}
