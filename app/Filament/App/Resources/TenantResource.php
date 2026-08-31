<?php

namespace App\Filament\App\Resources;

use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Shared permission and tenant-scope adapter for canonical Tenant Web resources.
 *
 * @template TModel of Model
 *
 * @extends resource<TModel>
 */
abstract class TenantResource extends Resource
{
    protected static string $viewPermission = 'dashboard.view';

    protected static ?string $createPermission = null;

    protected static ?string $updatePermission = null;

    protected static ?string $deletePermission = null;

    /** @var array<string, string|array<string, mixed>> */
    protected static array $formFields = [];

    /** @var array<string, string> */
    protected static array $tableFields = [];

    /** @var array<string, array<string, string>> */
    protected static array $filters = [];

    public static function form(Schema $schema): Schema
    {
        return $schema->components(array_map(
            fn (string | array $definition, string $name): Component => static::makeFormComponent($name, $definition),
            static::$formFields,
            array_keys(static::$formFields),
        ));
    }

    public static function table(Table $table): Table
    {
        $columns = [];

        foreach (static::$tableFields as $name => $type) {
            $column = TextColumn::make($name)
                ->label(str($name)->replace('.', ' ')->headline()->toString())
                ->searchable()
                ->sortable();

            if ($type === 'date') {
                $column->date();
            }

            if ($type === 'datetime') {
                $column->dateTime();
            }

            if ($type === 'badge') {
                $column->badge();
            }

            $columns[] = $column;
        }

        $filters = [];

        foreach (static::$filters as $name => $options) {
            $filters[] = SelectFilter::make($name)->options($options);
        }

        return $table
            ->columns($columns)
            ->filters($filters)
            ->recordActions([
                EditAction::make()->visible(fn (Model $record): bool => static::canEdit($record)),
                DeleteAction::make()->visible(fn (Model $record): bool => static::canDelete($record)),
            ]);
    }

    /** @return Builder<TModel> */
    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->tenant_id === null) {
            return parent::getEloquentQuery()->whereKey('__no_tenant__');
        }

        if (! static::allows(static::$viewPermission)) {
            return parent::getEloquentQuery()->whereKey('__no_resource_permission__');
        }

        return parent::getEloquentQuery()->where('tenant_id', $user->tenant_id);
    }

    public static function canViewAny(): bool
    {
        return static::allows(static::$viewPermission);
    }

    public static function canView(Model $record): bool
    {
        return static::belongsToCurrentTenant($record)
            && static::allows(static::$viewPermission)
            && static::recordIsAccessible($record);
    }

    public static function canCreate(): bool
    {
        return static::$createPermission !== null && static::allows(static::$createPermission);
    }

    public static function canEdit(Model $record): bool
    {
        return static::belongsToCurrentTenant($record)
            && static::recordIsAccessible($record)
            && static::$updatePermission !== null
            && static::allows(static::$updatePermission);
    }

    public static function canDelete(Model $record): bool
    {
        return static::belongsToCurrentTenant($record)
            && static::recordIsAccessible($record)
            && static::$deletePermission !== null
            && static::allows(static::$deletePermission);
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    protected static function allows(string $permission): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && $user->is_active
            && $user->tenant_id !== null
            && ($user->hasRole('admin') || $user->hasPermission($permission));
    }

    protected static function isCoachScoped(User $user): bool
    {
        return $user->hasRole('pelatih') && ! $user->hasRole('admin');
    }

    protected static function belongsToCurrentTenant(Model $record): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && $user->tenant_id !== null
            && (string) $record->getAttribute('tenant_id') === (string) $user->tenant_id;
    }

    protected static function recordIsAccessible(Model $record): bool
    {
        return true;
    }

    /** @return array<int, Component> */
    protected static function makeFormComponents(): array
    {
        return array_map(
            fn (string | array $definition, string $name): Component => static::makeFormComponent($name, $definition),
            static::$formFields,
            array_keys(static::$formFields),
        );
    }

    /** @param string|array<string, mixed> $definition */
    protected static function makeFormComponent(string $name, string | array $definition): Component
    {
        $type = is_array($definition) ? ($definition['type'] ?? 'text') : $definition;
        $label = str($name)->replace('_', ' ')->headline()->toString();

        if ($type === 'relation') {
            $model = $definition['model'];
            $model = class_exists($model) ? $model : 'App\\Models\\' . $model;
            $display = $definition['display'] ?? 'name';

            return Select::make($name)
                ->label($label)
                ->options(fn (): array => $model::query()
                    ->where('tenant_id', auth()->user()?->tenant_id)
                    ->orderBy($display)
                    ->pluck($display, 'id')
                    ->all())
                ->searchable()
                ->preload();
        }

        if ($type === 'select') {
            return Select::make($name)
                ->label($label)
                ->options($definition['options'] ?? [])
                ->searchable();
        }

        if ($type === 'date') {
            return DatePicker::make($name)->label($label);
        }

        if ($type === 'datetime') {
            return DateTimePicker::make($name)->label($label);
        }

        if ($type === 'boolean') {
            return Toggle::make($name)->label($label);
        }

        if ($type === 'number') {
            return TextInput::make($name)->label($label)->numeric();
        }

        if ($type === 'textarea') {
            return Textarea::make($name)->label($label)->rows(3);
        }

        if ($type === 'file') {
            return FileUpload::make($name)
                ->label($label)
                ->disk('public')
                ->visibility('public');
        }

        if ($type === 'password') {
            return TextInput::make($name)
                ->label($label)
                ->password()
                ->dehydrated(fn (?string $state): bool => filled($state));
        }

        if ($type === 'badge') {
            return TextInput::make($name)->label($label)->readOnly();
        }

        return TextInput::make($name)->label($label);
    }
}
