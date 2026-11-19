<?php

namespace App\Filament\App\Resources\FinanceBillQris;

use App\Filament\App\Resources\FinanceBillQris\Pages\ManageFinanceBillQris;
use App\Filament\App\Resources\TenantResource;
use App\Models\FinanceBillQris;
use App\Support\ImageStorage;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use UnitEnum;

class FinanceBillQrisResource extends TenantResource
{
    protected static ?string $model = FinanceBillQris::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static string | UnitEnum | null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'QRIS Tagihan';

    protected static ?string $modelLabel = 'QRIS Tagihan';

    protected static ?string $pluralModelLabel = 'QRIS Tagihan';

    protected static string $viewPermission = 'finance_payment.view';

    protected static ?string $createPermission = 'finance_payment.record';

    protected static ?string $updatePermission = 'finance_payment.record';

    protected static ?string $deletePermission = 'finance_payment.record';

    public static function form(Schema $schema): Schema
    {
        return $schema->components(static::formComponents());
    }

    /** @return array<int, Component> */
    public static function formComponents(): array
    {
        return [
            Section::make('QRIS Tagihan')
                ->description('Unggah QRIS statis untuk pembayaran tagihan siswa. Saat mengganti gambar, file QRIS lama akan dibersihkan otomatis.')
                ->schema([
                    FileUpload::make('photo_qris')
                        ->label('Foto QRIS')
                        ->image()
                        ->disk('s3')
                        ->visibility('public')
                        ->previewable(false)
                        ->directory('finance/bill-qris')
                        ->maxSize(ImageStorage::MAX_SIZE_KB)
                        ->acceptedFileTypes(ImageStorage::acceptedMimeTypes(includeGif: false))
                        ->helperText('Gunakan gambar QRIS yang jelas dan mudah dipindai. ' . ImageStorage::uploadHelperText(includeGif: false))
                        ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => ImageStorage::storeWithVisibility($file, 'finance/bill-qris', 'public'))
                        ->dehydrateStateUsing(fn (mixed $state): mixed => ImageStorage::guardPath($state, 'finance/bill-qris'))
                        ->required(fn (string $operation): bool => $operation === 'create')
                        ->columnSpanFull(),
                ])
                ->columns(1)
                ->columnSpanFull(),
        ];
    }

    public static function table(Table $table): Table
    {
        return parent::table($table)->columns([
            ImageColumn::make('photo_qris')->label('Foto QRIS')->disk('s3')->visibility('public')->square()->imageSize(80),
            TextColumn::make('created_at')->label('Dibuat')->dateTime()->timezone(fn (): string => static::tenantTimezone()),
            TextColumn::make('updated_at')->label('Diperbarui')->dateTime()->timezone(fn (): string => static::tenantTimezone()),
        ])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->orderByDesc('updated_at')->orderByDesc('id'))
            ->recordActions([
                EditAction::make()
                    ->modalWidth(Width::TwoExtraLarge)
                    ->visible(fn (Model $record): bool => static::canEdit($record)),
                DeleteAction::make()
                    ->visible(fn (Model $record): bool => static::canDelete($record)),
            ]);
    }

    public static function canCreate(): bool
    {
        $user = auth()->user();

        return parent::canCreate() && $user instanceof Model && ! static::getEloquentQuery()->exists();
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageFinanceBillQris::route('/'),
        ];
    }
}
