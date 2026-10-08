<?php

namespace App\Filament\App\Resources\BillTypes;

use App\Filament\App\Resources\TenantResource;
use App\Models\BillType;
use App\Services\NameCodeGenerator;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Support\RawJs;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use UnitEnum;

class BillTypeResource extends TenantResource
{
    protected static ?string $model = BillType::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Jenis Tagihan';

    protected static ?string $modelLabel = 'Jenis Tagihan';

    protected static ?string $pluralModelLabel = 'Jenis Tagihan';

    protected static ?string $deletePermission = 'bill_type.manage';

    protected static string $viewPermission = 'bill_type.view';

    protected static ?string $createPermission = 'bill_type.manage';

    protected static ?string $updatePermission = 'bill_type.manage';

    protected static array $formFields = ['name' => 'text', 'code' => 'text', 'default_amount' => 'number', 'billing_cycle' => 'text', 'description' => 'textarea', 'is_active' => 'boolean'];

    protected static array $tableFields = ['code' => 'text', 'name' => 'text', 'default_amount' => 'text', 'billing_cycle' => 'badge', 'is_active' => 'badge'];

    protected static array $filters = [];

    public static function form(Schema $schema): Schema
    {
        return $schema->components(static::formComponents());
    }

    /** @return array<int, Component> */
    public static function formComponents(): array
    {
        return [
            TextInput::make('name')
                ->label('Nama jenis tagihan')
                ->required()
                ->maxLength(150)
                ->live(onBlur: true)
                ->afterStateUpdated(function (Set $set, Get $get, ?string $state): void {
                    if (blank($get('code'))) {
                        $set('code', static::generateCode($state));
                    }
                }),
            TextInput::make('code')
                ->label('Kode tagihan')
                ->placeholder('Contoh: iuran_bulanan_661234')
                ->helperText('Kode otomatis dari nama, 2 digit kode Akademi, dan 4 digit acak. Kode tersimpan tidak berubah.')
                ->readOnly()
                ->required()
                ->alphaDash()
                ->maxLength(100)
                ->scopedUnique(
                    BillType::class,
                    'code',
                    ignoreRecord: true,
                    modifyQueryUsing: fn (Builder $query): Builder => $query->where('tenant_id', auth()->user()?->tenant_id),
                )
                ->validationMessages(['unique' => 'Kode jenis tagihan sudah digunakan.']),
            TextInput::make('default_amount')
                ->label('Nominal default')
                ->prefix('Rp')
                ->mask(RawJs::make("\$money(\$input, ',', '.', 0)"))
                ->stripCharacters('.')
                ->formatStateUsing(fn (mixed $state): mixed => filled($state) ? number_format((float) $state, 0, ',', '.') : $state)
                ->dehydrateStateUsing(fn (mixed $state): mixed => is_string($state) ? str_replace('.', '', $state) : $state)
                ->numeric()
                ->minValue(0)
                ->required(),
            Select::make('billing_cycle')
                ->label('Siklus tagihan')
                ->options([
                    'weekly' => 'Mingguan',
                    'monthly' => 'Bulanan',
                    'quarterly' => 'Per 3 bulan',
                    'four_monthly' => 'Per 4 bulan',
                    'yearly' => 'Tahunan',
                ])
                ->required(),
            Textarea::make('description')
                ->label('Deskripsi')
                ->rows(3),
            Toggle::make('is_active')
                ->label('Status aktif')
                ->default(true),
        ];
    }

    public static function table(Table $table): Table
    {
        return parent::table($table)->columns([
            TextColumn::make('code')->label('Kode')->searchable()->sortable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('name')->label('Nama jenis tagihan')->searchable()->sortable(),
            TextColumn::make('default_amount')
                ->label('Nominal default')
                ->formatStateUsing(fn (mixed $state): string => 'Rp' . number_format((float) $state, 0, ',', '.')),
            TextColumn::make('billing_cycle')
                ->label('Siklus tagihan')
                ->formatStateUsing(fn (string $state): string => static::billingCycleLabels()[$state] ?? $state)
                ->badge(),
            TextColumn::make('is_active')
                ->label('Status')
                ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                ->badge()
                ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
        ])
            ->filters([
                SelectFilter::make('is_active')
                    ->label('Status')
                    ->options(['1' => 'Aktif', '0' => 'Tidak aktif']),
                SelectFilter::make('billing_cycle')
                    ->label('Siklus tagihan')
                    ->options(static::billingCycleLabels()),
            ])
            ->filtersLayout(FiltersLayout::Modal)
            ->filtersFormColumns(['default' => 1, 'sm' => 2])
            ->filtersFormWidth(Width::Large)
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->withCount(['billingRules', 'studentFeeOverrides', 'financeBills', 'scholarships'])
                ->orderBy('name')
                ->orderBy('id'))
            ->recordActions([
                EditAction::make()
                    ->visible(fn (BillType $record): bool => static::canEdit($record)),
                DeleteAction::make()
                    ->icon(Heroicon::OutlinedTrash)
                    ->iconButton()
                    ->tooltip(fn (BillType $record): string => $record->hasRelatedRecords()
                        ? $record->deletionRestrictionMessage()
                        : 'Hapus jenis tagihan')
                    ->visible(fn (BillType $record): bool => static::canManageDelete($record))
                    ->disabled(fn (BillType $record): bool => ! static::canDelete($record))
                    ->before(function (BillType $record, DeleteAction $action): void {
                        if (static::canDelete($record)) {
                            return;
                        }

                        Notification::make()
                            ->warning()
                            ->title('Jenis tagihan tidak dapat dihapus')
                            ->body($record->deletionRestrictionMessage())
                            ->send();

                        $action->halt();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('deleteBillTypes')
                        ->label('Hapus jenis tagihan terpilih')
                        ->color('danger')
                        ->icon(Heroicon::OutlinedTrash)
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            abort_unless(static::allows('bill_type.manage'), 403);

                            $totalRecords = $records
                                ->filter(fn (mixed $record): bool => $record instanceof BillType)
                                ->count();
                            $deletableRecords = $records->filter(
                                fn (mixed $record): bool => $record instanceof BillType && static::canDelete($record),
                            );
                            $blockedRecords = $deletableRecords->filter(
                                fn (BillType $record): bool => $record->hasRelatedRecords(),
                            );
                            $deletedRecords = $deletableRecords->reject(
                                fn (BillType $record): bool => $record->hasRelatedRecords(),
                            );

                            $deletedRecords->each(fn (BillType $record): mixed => $record->delete());

                            $deletedCount = $deletedRecords->count();
                            $blockedCount = $blockedRecords->count();
                            $notification = Notification::make()
                                ->title("Menghapus {$deletedCount} dari {$totalRecords} jenis tagihan")
                                ->body($blockedCount > 0 ? "{$blockedCount} jenis tagihan tidak dapat dihapus." : null);

                            if ($deletedCount > 0) {
                                $notification->success()->send();

                                return;
                            }

                            $notification->warning()->send();
                        })
                        ->deselectRecordsAfterCompletion()
                        ->visible(fn (): bool => static::allows('bill_type.manage')),
                ]),
            ]);
    }

    /** @return array<string, string> */
    public static function billingCycleLabels(): array
    {
        return [
            'weekly' => 'Mingguan',
            'monthly' => 'Bulanan',
            'quarterly' => 'Per 3 bulan',
            'four_monthly' => 'Per 4 bulan',
            'yearly' => 'Tahunan',
        ];
    }

    public static function generateCode(?string $name): string
    {
        return app(NameCodeGenerator::class)->generate(
            BillType::class,
            $name,
            auth()->user()?->tenant_id,
            'code',
            100,
        );
    }

    public static function canDelete(Model $record): bool
    {
        return $record instanceof BillType
            && static::canManageDelete($record)
            && ! $record->hasRelatedRecords();
    }

    public static function canManageDelete(Model $record): bool
    {
        return $record instanceof BillType && parent::canDelete($record);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageBillTypes::route('/'),
        ];
    }
}
