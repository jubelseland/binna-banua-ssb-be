<?php

namespace App\Filament\App\Resources\Roles;

use App\Filament\App\Resources\TenantResource;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ViewField;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use UnitEnum;

class RoleResource extends TenantResource
{
    protected static ?string $model = Role::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Akun & Akses';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Peran & Izin';

    protected static ?string $modelLabel = 'Peran';

    protected static ?string $pluralModelLabel = 'Peran';

    protected static string $viewPermission = 'role.view';

    protected static ?string $createPermission = 'role.create';

    protected static ?string $updatePermission = 'role.update';

    protected static ?string $deletePermission = 'role.delete';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Peran')
                ->description('Buat peran khusus untuk mengatur akses pengguna di SSB.')
                ->extraAttributes(['class' => 'ssb-role-form'])
                ->columnSpanFull()
                ->schema([
                    Grid::make(['default' => 1, 'md' => 2])->schema([
                        TextInput::make('name')
                            ->label('Nama Peran')
                            ->placeholder('Contoh: Operator Keuangan')
                            ->required()
                            ->maxLength(150)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Set $set, ?string $state): void {
                                $set('code', static::codeFromName($state));
                            })
                            ->columnSpan(1),
                        TextInput::make('code')
                            ->label('Role')
                            ->placeholder('Terisi otomatis dari Nama Peran')
                            ->helperText('Kode role dibuat otomatis dalam lowercase dengan spasi diganti underscore.')
                            ->required()
                            ->alphaDash()
                            ->maxLength(100)
                            ->readOnly()
                            ->columnSpan(1),
                    ]),
                ]),
        ]);
    }

    public static function codeFromName(?string $name): string
    {
        return Str::slug($name ?? '', '_');
    }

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
        return parent::table($table)
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('code')
                    ->label('Role')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('users_count')
                    ->label('Pengguna')
                    ->counts('users')
                    ->badge()
                    ->color('info')
                    ->alignCenter()
                    ->placeholder('0')
                    ->sortable(),
                TextColumn::make('permissions_count')
                    ->label('Akses Fitur Dashboard')
                    ->counts('permissions')
                    ->badge()
                    ->color('success')
                    ->alignCenter()
                    ->placeholder('0')
                    ->sortable(),
            ])
            ->description('Kelola role dan akses fitur dashboard pengguna dalam satu tempat.')
            ->emptyStateHeading('Belum ada role')
            ->emptyStateDescription('Tambahkan role custom untuk mengatur akses fitur dashboard.')
            ->recordActions([
                EditAction::make()
                    ->label('Edit')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->iconButton()
                    ->tooltip('Edit peran')
                    ->visible(fn (Model $record): bool => static::canEdit($record)),
                Action::make('assignPermissions')
                    ->label('Atur Akses Fitur')
                    ->icon(Heroicon::OutlinedKey)
                    ->iconButton()
                    ->tooltip('Atur izin peran')
                    ->modalHeading('Atur Akses Fitur Dashboard')
                    ->modalDescription('Pilih akses yang dapat digunakan oleh pengguna dengan role ini.')
                    ->modalWidth('7xl')
                    ->modalSubmitActionLabel('Simpan Akses')
                    ->schema([
                        ViewField::make('permissions')
                            ->label('Daftar Modul dan Akses Fitur')
                            ->view('filament.forms.components.role-permissions-table')
                            ->columnSpanFull(),
                    ])
                    ->fillForm(fn (Role $record): array => ['permissions' => static::permissionFormRows($record)])
                    ->visible(fn (Role $record): bool => ! $record->is_system
                        && ($user = auth()->user()) instanceof User
                        && ($user->hasRole('admin') || $user->hasPermission('role.assign_permission')))
                    ->action(function (Role $record, array $data): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && ($user->hasRole('admin') || $user->hasPermission('role.assign_permission')), 403);
                        abort_unless((string) $record->tenant_id === (string) $user->tenant_id && ! $record->is_system, 403);
                        $permissionIds = collect($data['permissions'] ?? [])
                            ->flatMap(fn (array $module): array => collect($module['features'] ?? [])
                                ->flatMap(fn (array $feature): array => $feature['access'] ?? [])
                                ->all())
                            ->filter(fn (mixed $permissionId): bool => filled($permissionId))
                            ->values()
                            ->all();

                        $record->permissions()->sync(Permission::query()->whereIn('id', $permissionIds)->pluck('id')->all());
                        Notification::make()->success()->title('Akses fitur peran diperbarui')->send();
                    }),
                DeleteAction::make()
                    ->label('Hapus')
                    ->icon(Heroicon::OutlinedTrash)
                    ->iconButton()
                    ->tooltip('Hapus peran')
                    ->visible(fn (Model $record): bool => static::canDelete($record)),
            ]);
    }

    /**
     * @return list<array{module: string, features: list<array{access_options: array<string, string>, feature: string, access: list<string>}>}>
     */
    private static function permissionFormRows(Role $record): array
    {
        $assignedPermissionIds = $record->permissions()
            ->pluck('permissions.id')
            ->map(fn (mixed $permissionId): string => (string) $permissionId)
            ->all();

        return Permission::query()
            ->orderBy('module')
            ->orderBy('action')
            ->get()
            ->groupBy('module')
            ->map(function (Collection $modulePermissions) use ($assignedPermissionIds): array {
                /** @var Permission $firstPermission */
                $firstPermission = $modulePermissions->first();

                return [
                    'module' => static::humanizePermissionPart($firstPermission->module),
                    'features' => $modulePermissions
                        ->groupBy(fn (Permission $permission): string => static::permissionFeature($permission))
                        ->map(function (Collection $permissions) use ($assignedPermissionIds): array {
                            /** @var Permission $firstPermission */
                            $firstPermission = $permissions->first();
                            $accessOptions = $permissions->mapWithKeys(fn (Permission $permission): array => [
                                (string) $permission->getKey() => static::permissionAccessLabel($permission->action),
                            ])->all();

                            return [
                                'access_options' => $accessOptions,
                                'feature' => static::humanizePermissionPart(static::permissionFeature($firstPermission)),
                                'access' => array_values(array_intersect(array_keys($accessOptions), $assignedPermissionIds)),
                            ];
                        })
                        ->values()
                        ->all(),
                ];
            })
            ->values()
            ->all();
    }

    private static function permissionFeature(Permission $permission): string
    {
        $actionParts = explode('.', $permission->action);

        return count($actionParts) > 1
            ? implode('_', array_slice($actionParts, 0, -1))
            : $permission->module;
    }

    private static function humanizePermissionPart(string $value): string
    {
        return str($value)->replace('_', ' ')->headline()->toString();
    }

    private static function permissionAccessLabel(string $action): string
    {
        return match (str($action)->afterLast('.')->toString()) {
            'view' => 'Lihat',
            'create' => 'Tambah',
            'update' => 'Ubah',
            'delete', 'delete_draft' => 'Hapus',
            'manage' => 'Kelola',
            'activate' => 'Aktifkan',
            'deactivate', 'set_inactive' => 'Nonaktifkan',
            'reset_password' => 'Reset Password',
            'assign_role' => 'Atur Role',
            'review' => 'Tinjau',
            'accept' => 'Setujui',
            'reject' => 'Tolak',
            'assign' => 'Tetapkan',
            'transfer' => 'Transfer',
            'end_membership', 'end_assignment' => 'Akhiri',
            'preview' => 'Pratinjau',
            'execute' => 'Jalankan',
            'override_destination', 'override' => 'Override',
            'reschedule' => 'Jadwalkan Ulang',
            'change_coach' => 'Ganti Pelatih',
            'cancel' => 'Batalkan',
            'complete' => 'Selesaikan',
            'open' => 'Buka',
            'close' => 'Tutup',
            'export' => 'Ekspor',
            'admin_approve' => 'Setujui Admin',
            'admin_reject' => 'Tolak Admin',
            'record' => 'Catat',
            'reconcile' => 'Rekonsiliasi',
            'stock_update' => 'Perbarui Stok',
            'publish' => 'Publikasikan',
            'archive' => 'Arsipkan',
            'reorder' => 'Urutkan Ulang',
            default => static::humanizePermissionPart(str($action)->afterLast('.')->toString()),
        };
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageRoles::route('/'),
        ];
    }
}
