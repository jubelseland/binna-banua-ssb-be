<?php

namespace App\Filament\App\Resources\Roles;

use App\Filament\App\Resources\TenantResource;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class RoleResource extends TenantResource
{
    protected static ?string $model = Role::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Akun & Akses';

    protected static ?string $navigationLabel = 'Roles & Permissions';

    protected static ?string $modelLabel = 'Roles & Permissions';

    protected static ?string $pluralModelLabel = 'Roles & Permissions';

    protected static string $viewPermission = 'role.view';

    protected static ?string $createPermission = 'role.create';

    protected static ?string $updatePermission = 'role.update';

    protected static ?string $deletePermission = 'role.delete';

    protected static array $formFields = ['code' => 'text', 'name' => 'text'];

    protected static array $tableFields = ['code' => 'text', 'name' => 'text', 'is_system' => 'badge'];

    protected static array $filters = [];

    public static function canEdit(Model $record): bool
    {
        return $record instanceof Role
            && ! $record->is_system
            && parent::canEdit($record);
    }

    public static function canDelete(Model $record): bool
    {
        return $record instanceof Role
            && ! $record->is_system
            && parent::canDelete($record);
    }

    public static function table(Table $table): Table
    {
        return parent::table($table)->recordActions([
            Action::make('assignPermissions')
                ->label('Permissions')
                ->schema([
                    Select::make('permissions')
                        ->label('Permissions')
                        ->multiple()
                        ->options(fn (): array => Permission::query()
                            ->orderBy('module')
                            ->orderBy('code')
                            ->get()
                            ->groupBy('module')
                            ->map(fn ($permissions): array => $permissions->pluck('code', 'id')->all())
                            ->all()),
                ])
                ->fillForm(fn (Role $record): array => [
                    'permissions' => $record->permissions()->pluck('permissions.id')->all(),
                ])
                ->visible(fn (Role $record): bool => ! $record->is_system
                    && ($user = auth()->user()) instanceof User
                    && ($user->hasRole('admin') || $user->hasPermission('role.assign_permission')))
                ->action(function (Role $record, array $data): void {
                    $user = auth()->user();
                    abort_unless($user instanceof User && ($user->hasRole('admin') || $user->hasPermission('role.assign_permission')), 403);
                    abort_unless((string) $record->tenant_id === (string) $user->tenant_id && ! $record->is_system, 403);
                    $record->permissions()->sync($data['permissions'] ?? []);
                    Notification::make()->success()->title('Permissions role diperbarui')->send();
                }),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageRoles::route('/'),
        ];
    }
}
